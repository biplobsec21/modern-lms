<?php

declare(strict_types=1);

namespace App\Domain\Resources;

use App\Domain\DomainException;

/**
 * An archived resource is kept as it is: it cannot be changed or
 * superseded until it is restored.
 */
final class ResourceArchived extends DomainException
{
    public static function make(): self
    {
        return new self('This resource is archived. Restore it before changing it.');
    }
}
