<?php

declare(strict_types=1);

namespace App\Domain\Organizations;

use App\Domain\DomainException;

class InvalidOrganizationName extends DomainException
{
    public static function hasNoUrlSlug(): self
    {
        return new self('The organization name must contain at least one letter or number that can be used in its web address.');
    }
}
