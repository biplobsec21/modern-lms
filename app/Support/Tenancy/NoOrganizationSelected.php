<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use LogicException;

/**
 * Organization-owned data was touched with no organization selected. This is
 * always a programming error, never something to catch and continue from.
 */
final class NoOrganizationSelected extends LogicException
{
    public static function forRead(): self
    {
        return new self('No organization is selected; organization-owned data cannot be read or written.');
    }

    public static function forJob(string $job): self
    {
        return new self("Job [{$job}] carries no organization and cannot run.");
    }
}
