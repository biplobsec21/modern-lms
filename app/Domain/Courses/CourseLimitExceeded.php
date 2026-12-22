<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * Upper limits on the lists a course carries.
 */
final class CourseLimitExceeded extends DomainException
{
    public static function outcomes(): self
    {
        return new self('A course can have at most :max outcomes.', ['max' => CourseRules::MAX_OUTCOMES]);
    }

    public static function tags(): self
    {
        return new self('A course can have at most :max tags.', ['max' => CourseRules::MAX_TAGS]);
    }

    public static function prerequisites(): self
    {
        return new self('A course can have at most :max prerequisites.', ['max' => CourseRules::MAX_PREREQUISITES]);
    }

    public static function instructors(): self
    {
        return new self('A course can have at most :max instructors.', ['max' => CourseRules::MAX_INSTRUCTORS]);
    }
}
