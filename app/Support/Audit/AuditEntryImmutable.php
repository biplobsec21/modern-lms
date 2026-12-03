<?php

declare(strict_types=1);

namespace App\Support\Audit;

use LogicException;

/**
 * Raised when code tries to change or delete an audit entry (AUD-03).
 */
final class AuditEntryImmutable extends LogicException
{
    public static function onUpdate(): self
    {
        return new self('Audit entries are append-only and cannot be changed.');
    }

    public static function onDelete(): self
    {
        return new self('Audit entries can only be removed by the retention run.');
    }
}
