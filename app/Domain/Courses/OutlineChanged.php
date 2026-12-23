<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * A saved order that no longer matches the course's modules and lessons:
 * someone changed the outline in the meantime (CRS-04).
 */
final class OutlineChanged extends DomainException
{
    public static function make(): self
    {
        return new self('The outline has changed since you opened it. Reload the page and try again.');
    }
}
