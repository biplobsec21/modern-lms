<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Domain\Platform\FailedJobGone;
use App\Enums\AuditAction;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Platform\FailedJobSubject;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Illuminate\Support\Facades\DB;

/**
 * Queues a failed job again on its own connection and queue, removes it from
 * the failed list and records it in the platform history (OPS-07, AUD-06).
 * The job is pushed before the row is deleted, so a failure in between
 * leaves a duplicate rather than a lost job.
 */
final readonly class RetryFailedJob
{
    public function __construct(
        private AuditLog $audit,
        private QueueFactory $queue,
    ) {}

    /**
     * @throws FailedJobGone
     */
    public function handle(User $actor, string $uuid): void
    {
        DB::transaction(function () use ($actor, $uuid): void {
            $row = DB::table('failed_jobs')->where('uuid', $uuid)->lockForUpdate()->first();

            if ($row === null) {
                throw FailedJobGone::make();
            }

            $payload = json_decode((string) $row->payload, true);
            $payload = is_array($payload) ? $payload : [];

            if (isset($payload['attempts'])) {
                $payload['attempts'] = 0;
            }

            $this->queue->connection((string) $row->connection)->pushRaw((string) json_encode($payload), (string) $row->queue);

            DB::table('failed_jobs')->where('uuid', $uuid)->delete();

            $this->audit->recordPlatform(
                AuditAction::PlatformJobRetried,
                FailedJobSubject::from($uuid, $payload),
                metadata: ['queue' => (string) $row->queue],
                actor: $actor,
            );
        });
    }
}
