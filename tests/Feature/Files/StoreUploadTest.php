<?php

declare(strict_types=1);

use App\Actions\Files\StoreUpload;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Enums\ScanState;
use App\Jobs\Files\CheckStoredFile;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeFileScanner;
use Tests\Support\FileSamples;

/*
 * Storing an upload (RES-06 to RES-09, TEN-08): checked, stored privately
 * under the organization's prefix with a generated name, recorded as pending,
 * and checked in the background only once the record has committed.
 */

beforeEach(function () {
    Storage::fake('files');
    $this->organization = Organization::factory()->create();
    $this->uploader = User::factory()->create();
    $this->organization->addMember($this->uploader);
});

function storeLogo(Organization $organization, User $uploader, string $bytes, string $name): MediaFile
{
    return withinOrganization($organization, fn () => app(StoreUpload::class)->handle(
        $uploader, $organization, FilePurpose::OrganizationLogo, FileSamples::upload($bytes, $name),
    ));
}

it('records the upload as pending and stores the bytes under a generated name', function () {
    Queue::fake();
    $bytes = FileSamples::png();

    $file = storeLogo($this->organization, $this->uploader, $bytes, 'Logo Final (2).png');

    expect($file->original_name)->toBe('Logo Final (2).png')
        ->and($file->mime_type)->toBe('image/png')
        ->and($file->extension)->toBe('png')
        ->and($file->size)->toBe(strlen($bytes))
        ->and($file->checksum)->toBe(hash('sha256', $bytes))
        ->and($file->uploaded_by)->toBe($this->uploader->id)
        ->and($file->purpose)->toBe(FilePurpose::OrganizationLogo)
        ->and($file->scan_state)->toBe(ScanState::Pending)
        ->and($file->disk)->toBe('files')
        ->and($file->path)->toMatch('#^organizations/'.$this->organization->public_id.'/logos/[0-9a-z]{26}\.png$#')
        ->and($file->path)->not->toContain('Logo');

    Storage::disk('files')->assertExists($file->path);
    expect(Storage::disk('files')->get($file->path))->toBe($bytes);

    Queue::assertPushed(CheckStoredFile::class, fn (CheckStoredFile $job) => $job->fileId === $file->id
        && $job->organizationId() === $this->organization->id);
});

it('stores nothing for a refused upload', function (string $bytes, string $name) {
    Queue::fake();

    expect(fn () => storeLogo($this->organization, $this->uploader, $bytes, $name))->toThrow(UploadRefused::class);

    expect(withinOrganization($this->organization, fn () => MediaFile::query()->count()))->toBe(0)
        ->and(Storage::disk('files')->allFiles())->toBe([]);
    Queue::assertNothingPushed();
})->with([
    'html renamed' => fn () => [FileSamples::html(), 'logo.png'],
    'svg' => fn () => [FileSamples::svg(), 'logo.svg'],
]);

it('checks the file only after the record commits', function () {
    $scanner = FakeFileScanner::install();

    try {
        DB::transaction(function () {
            storeLogo($this->organization, $this->uploader, FileSamples::png(), 'logo.png');

            throw new RuntimeException('rolled back');
        });
    } catch (RuntimeException) {
    }

    expect($scanner->scanned)->toBe([])
        ->and(withinOrganization($this->organization, fn () => MediaFile::query()->count()))->toBe(0)
        ->and(Storage::disk('files')->allFiles())->toBe([]);
});
