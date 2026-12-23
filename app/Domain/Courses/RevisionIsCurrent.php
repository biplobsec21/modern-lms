<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * Restoring a revision that is what the lesson already holds (CRS-15).
 */
final class RevisionIsCurrent extends DomainException
{
    public static function make(): self
    {
        return new self('The lesson already holds this revision. There is nothing to restore.');
    }
}
