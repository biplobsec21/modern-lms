<?php

declare(strict_types=1);

namespace App\Domain\Programs;

use App\Domain\DomainException;

/**
 * Program codes are unique within an organization, ignoring case and
 * surrounding spaces (CRS-03). Course codes are a separate list.
 */
final class ProgramCodeTaken extends DomainException
{
    public static function make(): self
    {
        return new self('This organization already has a program with that code.');
    }
}
