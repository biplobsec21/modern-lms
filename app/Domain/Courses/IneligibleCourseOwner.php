<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * The owner of a course is an active member who may author or manage
 * courses (CRS-02).
 */
final class IneligibleCourseOwner extends DomainException
{
    public static function make(): self
    {
        return new self('The owner must be an active member who can author courses.');
    }
}
