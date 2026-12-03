<?php

declare(strict_types=1);

namespace App\Support\Queue;

use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Log;

/**
 * Writes one structured error entry when a job fails for good (OPS-07;
 * openspec: background-jobs, design decision 7). A job released for another
 * try never gets here. The entry names the job and where it ran, never the
 * payload or the exception message, so passcodes, mobile numbers and names
 * stay out of the log. The full record stays in `failed_jobs`.
 */
final class LogFailedJob
{
    public function __invoke(JobFailed $event): void
    {
        $job = $event->job;
        $payload = $job->payload();

        Log::error('queue.job_failed', [
            'job' => $job->resolveName(),
            'queue' => $job->getQueue(),
            'connection' => $event->connectionName,
            'uuid' => $job->uuid(),
            'organization_id' => is_int($payload['organization_id'] ?? null) ? $payload['organization_id'] : null,
            'attempts' => $job->attempts(),
            'exception' => $event->exception::class,
        ]);
    }
}
