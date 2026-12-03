<?php

declare(strict_types=1);

namespace App\Support\Audit;

use RuntimeException;

/**
 * Audit entries cannot be written or verified without the chain key (AUD-07).
 */
final class AuditKeyMissing extends RuntimeException
{
    public static function forVersion(int $version): self
    {
        return new self("No audit chain key for version {$version}. Set AUDIT_CHAIN_KEY (generate one with `openssl rand -base64 32`) or list older keys in AUDIT_CHAIN_PREVIOUS_KEYS.");
    }
}
