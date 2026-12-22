<?php

declare(strict_types=1);

namespace App\Domain\Programs;

use App\Domain\DomainException;

/**
 * The owner of a program is an active member who may manage programs
 * (CRS-03).
 */
final class IneligibleProgramOwner extends DomainException
{
    public static function make(): self
    {
        return new self('The owner must be an active member who can manage programs.');
    }
}
