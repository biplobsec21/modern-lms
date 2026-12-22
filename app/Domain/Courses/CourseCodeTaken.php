<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * Course codes are unique within an organization, ignoring case and
 * surrounding spaces (CRS-02).
 */
final class CourseCodeTaken extends DomainException
{
    public static function inOrganization(): self
    {
        return new self('This organization already has a course with that code.');
    }
}
