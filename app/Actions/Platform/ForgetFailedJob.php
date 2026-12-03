<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Domain\Platform\FailedJobGone;
use App\Enums\AuditAction;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Platform\FailedJobSubject;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a failed job without running it again, and records it in the
 * platform history (OPS-07, AUD-06).
 */
final readonly class ForgetFailedJob
{
    public function __construct(private AuditLog $audit) {}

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

            DB::table('failed_jobs')->where('uuid', $uuid)->delete();

            $this->audit->recordPlatform(
                AuditAction::PlatformJobForgotten,
                FailedJobSubject::from($uuid, is_array($payload) ? $payload : []),
                metadata: ['queue' => (string) $row->queue],
                actor: $actor,
            );
        });
    }
}
