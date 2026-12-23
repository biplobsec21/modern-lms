<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * Upper limits on what a course outline holds.
 */
final class OutlineLimitExceeded extends DomainException
{
    public static function modules(): self
    {
        return new self('A course can have at most :max modules.', ['max' => OutlineRules::MAX_MODULES]);
    }

    public static function lessons(): self
    {
        return new self('A module can have at most :max lessons.', ['max' => OutlineRules::MAX_LESSONS_PER_MODULE]);
    }

    public static function objectives(): self
    {
        return new self('A lesson can have at most :max objectives.', ['max' => OutlineRules::MAX_OBJECTIVES]);
    }

    public static function images(): self
    {
        return new self('A lesson can have at most :max images.', ['max' => OutlineRules::MAX_IMAGES_PER_LESSON]);
    }
}
