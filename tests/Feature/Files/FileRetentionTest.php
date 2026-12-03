<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\ScanState;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\FileRetention;
use Carbon\CarbonInterface;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/*
 * Cleanup of unused and failed files (RES-07, SEC-08): daily, each file
 * handled inside its own organization, and a file in use never deleted.
 */

beforeEach(function () {
    Storage::fake('files');
    Carbon::setTestNow('2027-03-10 02:15:00');
});

afterEach(fn () => Carbon::setTestNow());

function retainedFile(Organization $organization, string $state, CarbonInterface $createdAt, array $attributes = []): MediaFile
{
    $file = MediaFile::factory()->{$state}()->create([
        'organization_id' => $organization->id,
        'created_at' => $createdAt,
        ...$attributes,
    ]);

    Storage::disk('files')->put($file->path, 'bytes');

    return $file;
}

function fileExists(MediaFile $file): bool
{
    return withinOrganization($file->organization, fn () => MediaFile::query()->whereKey($file->id)->exists());
}

it('deletes an abandoned clean upload after 24 hours, with its bytes', function () {
    $organization = Organization::factory()->create();
    $old = retainedFile($organization, 'clean', now()->subHours(25));
    $recent = retainedFile($organization, 'clean', now()->subHours(23));

    app(FileRetention::class)->run();

    expect(fileExists($old))->toBeFalse()->and(fileExists($recent))->toBeTrue();
    Storage::disk('files')->assertMissing($old->path);
    Storage::disk('files')->assertExists($recent->path);
});

it('keeps a file in use as a logo, however old it is', function () {
    $organization = Organization::factory()->create();
    $logo = retainedFile($organization, 'attached', now()->subYears(2));
    $organization->forceFill(['logo_media_file_id' => $logo->id])->save();

    app(FileRetention::class)->run();

    expect(fileExists($logo))->toBeTrue();
    Storage::disk('files')->assertExists($logo->path);
});

it('rejects a file stuck in the check for more than 7 days, deleting its bytes', function () {
    $organization = Organization::factory()->create();
    $stuck = retainedFile($organization, 'pending', now()->subDays(8));
    $waiting = retainedFile($organization, 'pending', now()->subDays(6));

    app(FileRetention::class)->run();

    $stuck = withinOrganization($organization, fn () => $stuck->fresh());
    expect($stuck->scan_state)->toBe(ScanState::Rejected)
        ->and($stuck->scan_detail)->toBe('Check did not finish')
        ->and($stuck->isDownloadable())->toBeFalse()
        ->and(withinOrganization($organization, fn () => $waiting->fresh())->scan_state)->toBe(ScanState::Pending)
        ->and(auditEntries($organization, AuditAction::FileRejected))->toHaveCount(1);
    Storage::disk('files')->assertMissing($stuck->path);
});

it('removes infected and rejected records 30 days after the outcome', function (string $state) {
    $organization = Organization::factory()->create();
    $old = retainedFile($organization, $state, now()->subDays(60), ['checked_at' => now()->subDays(31)]);
    $recent = retainedFile($organization, $state, now()->subDays(60), ['checked_at' => now()->subDays(29)]);

    app(FileRetention::class)->run();

    expect(fileExists($old))->toBeFalse()->and(fileExists($recent))->toBeTrue();
})->with(['infected', 'rejected']);

it('handles files of several organizations, each inside its own organization', function () {
    [$first, $second] = Organization::factory()->count(2)->create();
    $files = [
        retainedFile($first, 'clean', now()->subDays(2)),
        retainedFile($second, 'clean', now()->subDays(2)),
    ];
    $seen = [];
    MediaFile::deleting(function (MediaFile $file) use (&$seen) {
        $seen[] = [$file->organization_id, app(CurrentOrganization::class)->id(), app(CurrentOrganization::class)->isCrossOrganization()];
    });

    $result = app(FileRetention::class)->run();

    expect($result->unusedDeleted)->toBe(2)
        ->and($seen)->toEqualCanonicalizing([[$first->id, $first->id, false], [$second->id, $second->id, false]])
        ->and(fileExists($files[0]))->toBeFalse()
        ->and(fileExists($files[1]))->toBeFalse()
        ->and(app(CurrentOrganization::class)->has())->toBeFalse();
});

it('runs daily from the scheduler and reports what it did', function () {
    retainedFile(Organization::factory()->create(), 'clean', now()->subDays(2));

    $this->artisan('lms:files:prune')
        ->expectsOutputToContain('Deleted 1 unused files, rejected 0 files whose check never finished, removed 0 refused records.')
        ->assertSuccessful();

    $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains((string) $event->command, 'lms:files:prune'));
    expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('15 2 * * *');
});
