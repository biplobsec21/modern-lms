<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * Sending a course back, suspending it and retiring it each need a note or
 * reason, so the course's history says why (CRS-15).
 */
final class CourseNoteMissing extends DomainException
{
    public static function make(): self
    {
        return new self('Give a reason, so the history of the course says why.');
    }
}
