<?php

declare(strict_types=1);

namespace App\Jobs\Files;

use App\Actions\Files\CheckFile;
use App\Models\MediaFile;
use App\Support\Files\Scanning\ScannerUnavailable;
use App\Support\Queue\QueueName;
use App\Support\Tenancy\Jobs\OrganizationScopedJob;
use App\Support\Tenancy\Jobs\RunsWithOrganization;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;

/**
 * The background check of one stored file (SEC-08), run with the file's
 * organization selected (TEN-07). A scanner outage leaves the file pending
 * and releases the job to try again; after the last try the daily cleanup
 * rejects whatever is still pending after 7 days. Its payload holds only the
 * file's id, so it is not encrypted.
 */
#[Queue(QueueName::Default)]
#[Tries(8)]
#[Timeout(120)]
class CheckStoredFile implements OrganizationScopedJob, ShouldBeUnique, ShouldQueue
{
    use Queueable, RunsWithOrganization;

    public int $fileId;

    public function __construct(MediaFile $file)
    {
        $this->fileId = $file->id;
        $this->captureOrganization();
    }

    /**
     * Seconds to wait before each retry, about 2 hours in all.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 60, 120, 300, 600, 900, 1800, 3600];
    }

    public function uniqueId(): string
    {
        return (string) $this->fileId;
    }

    public function handle(CheckFile $check): void
    {
        // Found only inside the job's own organization.
        $file = MediaFile::query()->find($this->fileId);

        if ($file === null) {
            return;
        }

        try {
            $check->handle($file);
        } catch (ScannerUnavailable $unavailable) {
            report($unavailable);

            $backoff = $this->backoff();
            $this->release($backoff[min(max($this->attempts(), 1) - 1, count($backoff) - 1)]);
        }
    }
}
