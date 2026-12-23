<?php

declare(strict_types=1);

use App\Actions\Files\CheckFile;
use App\Actions\Files\StoreUpload;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Enums\AuditAction;
use App\Enums\ScanState;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeFileScanner;
use Tests\Support\FileSamples;

/*
 * The background check for files of the resource library (RES-06, SEC-08):
 * a document is released as it was uploaded, an image is saved again, and a
 * document with macros that reaches the check is rejected.
 */

beforeEach(function () {
    Storage::fake('files');
    $this->organization = Organization::factory()->create();
    $this->uploader = User::factory()->create();
    $this->organization->addMember($this->uploader);
});

function pendingResourceFile(Organization $organization, User $uploader, string $bytes, string $name): MediaFile
{
    $queue = app('queue');
    Queue::fake();

    $file = withinOrganization($organization, fn () => app(StoreUpload::class)->handle(
        $uploader, $organization, FilePurpose::Resource, FileSamples::upload($bytes, $name),
    ));

    Queue::swap($queue);

    return $file;
}

function checkResourceFile(MediaFile $file): MediaFile
{
    withinOrganization($file->organization, fn () => app(CheckFile::class)->handle($file));

    return withinOrganization($file->organization, fn () => MediaFile::query()->findOrFail($file->id));
}

it('releases a document exactly as it was uploaded', function (Closure $bytes, string $name) {
    $scanner = FakeFileScanner::install()->reportsClean();
    $original = $bytes();
    $file = checkResourceFile(pendingResourceFile($this->organization, $this->uploader, $original, $name));

    expect($file->scan_state)->toBe(ScanState::Clean)
        ->and($scanner->scanned)->toBe([$original])
        ->and(Storage::disk('files')->get($file->path))->toBe($original)
        ->and($file->checksum)->toBe(hash('sha256', $original))
        ->and($file->size)->toBe(strlen($original))
        ->and($file->isDownloadable())->toBeTrue();
})->with([
    'pdf' => [fn () => FileSamples::pdf(), 'torque.pdf'],
    'docx' => [fn () => FileSamples::office('docx'), 'handout.docx'],
    'docx the detector calls an archive' => [fn () => FileSamples::office('docx', ['relsFirst' => true]), 'handout.docx'],
    'xlsx' => [fn () => FileSamples::office('xlsx'), 'marks.xlsx'],
    'csv' => [fn () => FileSamples::csv(), 'marks.csv'],
    'txt' => [fn () => FileSamples::text(), 'checklist.txt'],
]);

it('saves an image of the library again without its metadata', function () {
    FakeFileScanner::install()->reportsClean();
    $original = FileSamples::jpegWithExif();
    $file = checkResourceFile(pendingResourceFile($this->organization, $this->uploader, $original, 'workshop.jpg'));
    $stored = Storage::disk('files')->get($file->path);

    expect($file->scan_state)->toBe(ScanState::Clean)
        ->and($stored)->not->toContain('SecretCamera')
        ->and($file->checksum)->toBe(hash('sha256', $stored));
});

it('refuses a macro-enabled document at upload and stores nothing', function () {
    $macro = FileSamples::office('docx', ['parts' => ['word/vbaProject.bin' => 'x']]);

    expect(fn () => pendingResourceFile($this->organization, $this->uploader, $macro, 'letter.docx'))
        ->toThrow(UploadRefused::class, 'This document contains macros or ActiveX controls');
    expect(MediaFile::query()->withoutGlobalScopes()->count())->toBe(0)
        ->and(Storage::disk('files')->allFiles())->toBe([]);
});

it('rejects a document with macros that reaches the check, and deletes its bytes', function () {
    FakeFileScanner::install()->reportsClean();
    $file = pendingResourceFile($this->organization, $this->uploader, FileSamples::office('docx'), 'letter.docx');

    // The stored bytes are swapped for a macro-enabled document, with the
    // record made to match, as if the upload check had been passed by.
    $macro = FileSamples::office('docx', ['parts' => ['word/vbaProject.bin' => 'x']]);
    Storage::disk('files')->put($file->path, $macro);
    withinOrganization($this->organization, fn () => $file->forceFill(['size' => strlen($macro), 'checksum' => hash('sha256', $macro)])->save());

    $file = checkResourceFile($file);

    expect($file->scan_state)->toBe(ScanState::Rejected)
        ->and($file->scan_detail)->toBe('Type check failed: '.UploadRefused::DOCUMENT_MACROS)
        ->and($file->isDownloadable())->toBeFalse();
    Storage::disk('files')->assertMissing($file->path);
    expect(auditEntries($this->organization, AuditAction::FileRejected))->toHaveCount(1);
});

it('marks an infected document and deletes its bytes', function () {
    FakeFileScanner::install()->reportsInfected('Doc.Dropper.Test');
    $file = checkResourceFile(pendingResourceFile($this->organization, $this->uploader, FileSamples::pdf(), 'notes.pdf'));

    expect($file->scan_state)->toBe(ScanState::Infected);
    Storage::disk('files')->assertMissing($file->path);
});
