<?php

declare(strict_types=1);

namespace App\Domain\Teams;

use App\Domain\DomainException;

class InvalidTeamName extends DomainException
{
    public static function hasNoUrlSlug(): self
    {
        return new self('The team name must contain at least one letter or number that can be used in its web address.');
    }
}
