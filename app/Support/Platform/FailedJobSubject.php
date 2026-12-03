<?php

declare(strict_types=1);

namespace App\Support\Platform;

use App\Support\Audit\AuditSubject;

/**
 * The audit subject for a failed job: its uuid and job name, never the
 * payload.
 */
final class FailedJobSubject
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public static function from(string $uuid, array $payload): AuditSubject
    {
        return new AuditSubject(
            'failed_job',
            $uuid,
            is_string($payload['displayName'] ?? null) ? $payload['displayName'] : null,
        );
    }
}
