<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * A lifecycle move that the course's current state does not allow (CRS-08).
 */
final class CourseMoveNotAllowed extends DomainException
{
    public static function make(): self
    {
        return new self('That step is not available for this course now. Reload the page and try again.');
    }
}
