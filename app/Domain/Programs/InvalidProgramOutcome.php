<?php

declare(strict_types=1);

namespace App\Domain\Programs;

use App\Domain\DomainException;

/**
 * A program only rewrites outcomes of its own.
 */
final class InvalidProgramOutcome extends DomainException
{
    public static function make(): self
    {
        return new self('An outcome does not belong to this program.');
    }
}
