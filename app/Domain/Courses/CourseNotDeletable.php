<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * Only a course that was never published can be deleted (IMP-07).
 */
final class CourseNotDeletable extends DomainException
{
    public static function published(): self
    {
        return new self('A course that has been published cannot be deleted. Archive or retire it instead.');
    }

    public static function inReview(): self
    {
        return new self('This course is in review. Withdraw or decide the review before deleting it.');
    }
}
