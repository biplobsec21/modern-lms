<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * A change to a course that is not open for editing: in review, archived or
 * retired (CRS-08).
 */
final class CourseNotEditable extends DomainException
{
    public static function inReview(): self
    {
        return new self('This course is in review and cannot be changed. Withdraw the review to keep editing.');
    }

    public static function archived(): self
    {
        return new self('This course is archived and cannot be changed. Restore it first.');
    }

    public static function retired(): self
    {
        return new self('This course is retired and cannot be changed.');
    }
}
