<?php

declare(strict_types=1);

namespace App\Support\Audit;

use RuntimeException;

/**
 * Audit entries must be kept at least the minimum period (AUD-05).
 */
final class RetentionTooShort extends RuntimeException
{
    public static function below(string $history, int $months, int $minimum): self
    {
        return new self("Audit retention for the {$history} history is {$months} months; the minimum is {$minimum} months. Raise AUDIT_RETENTION_".strtoupper($history).'_MONTHS.');
    }
}
