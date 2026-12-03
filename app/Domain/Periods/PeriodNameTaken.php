<?php

declare(strict_types=1);

namespace App\Domain\Periods;

use App\Domain\DomainException;

/**
 * Period names are unique within an organization, ignoring case and
 * surrounding spaces (ORG-14).
 */
final class PeriodNameTaken extends DomainException
{
    public static function inOrganization(): self
    {
        return new self('This organization already has a period with that name.');
    }
}
