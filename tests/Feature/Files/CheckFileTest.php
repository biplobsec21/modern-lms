<?php

declare(strict_types=1);

use App\Actions\Files\CheckFile;
use App\Actions\Files\StoreUpload;
use App\Domain\Files\FilePurpose;
use App\Enums\AuditAction;
use App\Enums\ScanState;
use App\Jobs\Files\CheckStoredFile;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use App\Support\Files\Scanning\FileScanner;
use App\Support\Files\Scanning\LocalFileScanner;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Bus\UniqueLock;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeFileScanner;
use Tests\Support\FileSamples;

/*
 * The background check (SEC-08): verify again, scan the bytes as uploaded,
 * re-encode images without metadata, then clean, infected or rejected.
 * Refused files lose their bytes and are audited (AUD-01, SEC-12).
 */

beforeEach(function () {
    Storage::fake('files');
    $this->organization = Organization::factory()->create();
    $this->uploader = User::factory()->create();
    $this->organization->addMember($this->uploader);
});

/**
 * A pending upload whose check has not run yet.
 */
function pendingUpload(Organization $organization, User $uploader, string $bytes, string $name = 'logo.png'): MediaFile
{
    $queue = app('queue');
    Queue::fake();

    $file = withinOrganization($organization, fn () => app(StoreUpload::class)->handle(
        $uploader, $organization, FilePurpose::OrganizationLogo, FileSamples::upload($bytes, $name),
    ));

    Queue::swap($queue);

    return $file;
}

function checkNow(MediaFile $file): MediaFile
{
    withinOrganization($file->organization, fn () => app(CheckFile::class)->handle($file));

    return withinOrganization($file->organization, fn () => MediaFile::query()->findOrFail($file->id));
}

it('releases a clean image without its original metadata', function () {
    $scanner = FakeFileScanner::install()->reportsClean();
    $original = FileSamples::jpegWithExif();
    $file = pendingUpload($this->organization, $this->uploader, $original, 'photo.jpg');

    expect($original)->toContain('SecretCamera');

    $file = checkNow($file);
    $stored = Storage::disk('files')->get($file->path);

    expect($file->scan_state)->toBe(ScanState::Clean)
        ->and($file->checked_at)->not->toBeNull()
        ->and($scanner->scanned)->toBe([$original])
        ->and($stored)->not->toContain('SecretCamera')
        ->and($stored)->not->toContain('Exif')
        ->and($file->checksum)->toBe(hash('sha256', $stored))
        ->and($file->size)->toBe(strlen($stored))
        ->and($file->isDownloadable())->toBeTrue();
});

it('keeps PNG, JPEG and WebP in their own format', function (string $bytes, string $name, string $type) {
    FakeFileScanner::install();
    $file = checkNow(pendingUpload($this->organization, $this->uploader, $bytes, $name));

    expect($file->scan_state)->toBe(ScanState::Clean)
        ->and((new finfo(FILEINFO_MIME_TYPE))->buffer(Storage::disk('files')->get($file->path)))->toBe($type);
})->with([
    'png' => fn () => [FileSamples::png(), 'logo.png', 'image/png'],
    'jpeg' => fn () => [FileSamples::jpeg(), 'logo.jpg', 'image/jpeg'],
    'webp' => fn () => [FileSamples::webp(), 'logo.webp', 'image/webp'],
]);

it('marks an infected file, deletes its bytes and audits it', function () {
    $log = fakeSecurityLog();
    FakeFileScanner::install()->reportsInfected('Win.Test.EICAR_HDB-1');
    $file = pendingUpload($this->organization, $this->uploader, FileSamples::png());

    $file = checkNow($file);

    expect($file->scan_state)->toBe(ScanState::Infected)
        ->and($file->scan_detail)->toBe('Win.Test.EICAR_HDB-1')
        ->and($file->isDownloadable())->toBeFalse();
    Storage::disk('files')->assertMissing($file->path);

    $entries = auditEntries($this->organization, AuditAction::FileInfected);
    expect($entries)->toHaveCount(1)
        ->and($entries[0]->subject_type)->toBe('file')
        ->and($entries[0]->subject_public_id)->toBe($file->public_id)
        ->and($entries[0]->subject_label)->toBe('logo.png')
        ->and($entries[0]->reason)->toBe('Win.Test.EICAR_HDB-1')
        ->and($entries[0]->metadata['uploader'])->toBe($this->uploader->public_id)
        ->and(json_encode($entries[0]->toArray()))->not->toContain($file->path);

    $lines = collect($log->getRecords())->where('message', 'file.infected');
    expect($lines)->toHaveCount(1)
        ->and($lines->first()->context['subject'])->toBe($file->public_id)
        ->and($lines->first()->context['metadata']['uploader'])->toBe($this->uploader->public_id);
});

it('flags the EICAR test file with the local scanner', function () {
    app()->instance(FileScanner::class, new LocalFileScanner);
    $file = checkNow(pendingUpload($this->organization, $this->uploader, FileSamples::png().FileSamples::EICAR));

    expect($file->scan_state)->toBe(ScanState::Infected)
        ->and($file->scan_detail)->toBe(LocalFileScanner::SIGNATURE);
});

it('leaves the file pending and releases the job when the scanner is unavailable', function () {
    FakeFileScanner::install()->isUnavailable();
    $file = pendingUpload($this->organization, $this->uploader, FileSamples::png());

    $job = withinOrganization($this->organization, fn () => (new CheckStoredFile($file))->withFakeQueueInteractions());
    withinOrganization($this->organization, fn () => $job->handle(app(CheckFile::class)));

    $job->assertReleased(30);
    $file = withinOrganization($this->organization, fn () => $file->fresh());
    expect($file->scan_state)->toBe(ScanState::Pending)
        ->and($file->isDownloadable())->toBeFalse();
    Storage::disk('files')->assertExists($file->path);
    expect(auditEntries($this->organization, AuditAction::FileRejected))->toHaveCount(0);
});

it('rejects a file whose stored bytes changed, went missing or are too large an image', function (Closure $tamper, string $reason) {
    $scanner = FakeFileScanner::install();
    $file = pendingUpload($this->organization, $this->uploader, FileSamples::png());

    $tamper($file);
    $file = checkNow($file);

    expect($file->scan_state)->toBe(ScanState::Rejected)
        ->and($file->scan_detail)->toBe($reason);
    Storage::disk('files')->assertMissing($file->path);
    expect(auditEntries($this->organization, AuditAction::FileRejected))->toHaveCount(1);
})->with([
    'changed' => [fn (MediaFile $file) => Storage::disk('files')->put($file->path, FileSamples::png(65, 65)), CheckFile::CHANGED],
    'missing' => [fn (MediaFile $file) => Storage::disk('files')->delete($file->path), CheckFile::MISSING],
]);

it('rejects an image over the dimension limit before decoding it', function () {
    $scanner = FakeFileScanner::install();
    $file = pendingUpload($this->organization, $this->uploader, FileSamples::png(4097, 1));

    $file = checkNow($file);

    expect($file->scan_state)->toBe(ScanState::Rejected)
        ->and($file->scan_detail)->toBe('Image is larger than 4096 pixels');
});

it('does nothing to a file that is no longer pending', function () {
    $scanner = FakeFileScanner::install();
    $file = pendingUpload($this->organization, $this->uploader, FileSamples::png());
    withinOrganization($this->organization, fn () => $file->forceFill(['scan_state' => ScanState::Rejected])->save());

    checkNow($file);

    expect($scanner->scanned)->toBe([]);
    Storage::disk('files')->assertExists($file->path);
});

it('runs the queued check with the file\'s organization selected', function () {
    config(['queue.default' => 'sync']);
    FakeFileScanner::install();
    $file = pendingUpload($this->organization, $this->uploader, FileSamples::png());
    $job = withinOrganization($this->organization, fn () => new CheckStoredFile($file));
    // The faked first dispatch still holds the job's uniqueness lock.
    (new UniqueLock(cache()->store()))->release($job);

    expect(app(CurrentOrganization::class)->has())->toBeFalse();

    dispatch($job);

    expect(withinOrganization($this->organization, fn () => $file->fresh())->scan_state)->toBe(ScanState::Clean)
        ->and(app(CurrentOrganization::class)->has())->toBeFalse();
});
