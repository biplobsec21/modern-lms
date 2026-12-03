<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Actions\Files\CheckFile;
use App\Enums\ScanState;
use App\Models\MediaFile;
use App\Models\Organization;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The approved cross-organization access to stored files, for the daily
 * cleanup (RES-07, SEC-08). Files are found across organizations, then each
 * is handled with its own organization selected (TEN-07):
 *
 *  - clean files nothing started using are deleted after 24 hours;
 *  - files still pending after 7 days lose their bytes and are rejected;
 *  - records of infected and rejected files are deleted after 30 days.
 *
 * A file in use (attached) is never touched.
 */
final class FileRetention
{
    private const int CHUNK = 200;

    public function __construct(
        private readonly CurrentOrganization $current,
        private readonly CheckFile $check,
    ) {}

    public function run(): FileRetentionResult
    {
        $retention = (array) config('lms.files.retention');

        $unused = $this->each(
            fn (Builder $query) => $query->where('scan_state', ScanState::Clean)
                ->whereNull('attached_at')
                ->where('created_at', '<', now()->subHours((int) $retention['unused_hours'])),
            function (MediaFile $file): void {
                $file->deleteBytes();
                $file->delete();
            },
        );

        $unfinished = $this->each(
            fn (Builder $query) => $query->where('scan_state', ScanState::Pending)
                ->where('created_at', '<', now()->subDays((int) $retention['pending_days'])),
            fn (MediaFile $file) => $this->check->rejectUnfinished($file),
        );

        $refused = $this->each(
            fn (Builder $query) => $query->whereIn('scan_state', [ScanState::Infected, ScanState::Rejected])
                ->whereNull('attached_at')
                ->where('checked_at', '<', now()->subDays((int) $retention['refused_days'])),
            function (MediaFile $file): void {
                $file->deleteBytes();
                $file->delete();
            },
        );

        return new FileRetentionResult($unused, $unfinished, $refused);
    }

    /**
     * Find matching files across organizations, then handle each inside its
     * own organization.
     *
     * @param  Closure(Builder<MediaFile>): Builder<MediaFile>  $matching
     * @param  Closure(MediaFile): void  $handle
     */
    private function each(Closure $matching, Closure $handle): int
    {
        $count = 0;

        do {
            /** @var Collection<int, MediaFile> $batch */
            $batch = Tenancy::acrossOrganizations(
                fn () => $matching(MediaFile::query())->orderBy('id')->limit(self::CHUNK)->get(['id', 'organization_id']),
            );

            foreach ($batch->groupBy('organization_id') as $organizationId => $files) {
                $organization = Organization::withTrashed()->find($organizationId);

                if ($organization === null) {
                    continue;
                }

                $this->current->runAs($organization, function () use ($files, $handle, &$count): void {
                    $ids = $files->pluck('id')->all();

                    foreach (MediaFile::query()->whereIn('id', $ids)->get() as $file) {
                        $handle($file);
                        $count++;
                    }
                });
            }
        } while ($batch->count() === self::CHUNK);

        return $count;
    }
}
