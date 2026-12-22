<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * A course is never its own prerequisite, directly or through other
 * courses (CRS-02).
 */
final class CircularPrerequisites extends DomainException
{
    public static function make(): self
    {
        return new self('A course cannot require itself, directly or through other courses.');
    }
}
