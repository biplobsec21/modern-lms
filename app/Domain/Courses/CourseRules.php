<?php

declare(strict_types=1);

namespace App\Domain\Courses;

/**
 * Limits on what one course carries (CRS-02). Form requests use them for
 * field errors; the Actions enforce them whoever asks.
 */
final class CourseRules
{
    public const int MAX_OUTCOMES = 30;

    public const int MAX_OUTCOME_LENGTH = 500;

    public const int MAX_TAGS = 10;

    public const int MAX_TAG_LENGTH = 40;

    public const int MAX_PREREQUISITES = 20;

    public const int MAX_INSTRUCTORS = 30;

    /**
     * @throws CourseLimitExceeded
     */
    public static function assertWithinLimits(int $outcomes, int $tags, int $prerequisites, int $instructors): void
    {
        match (true) {
            $outcomes > self::MAX_OUTCOMES => throw CourseLimitExceeded::outcomes(),
            $tags > self::MAX_TAGS => throw CourseLimitExceeded::tags(),
            $prerequisites > self::MAX_PREREQUISITES => throw CourseLimitExceeded::prerequisites(),
            $instructors > self::MAX_INSTRUCTORS => throw CourseLimitExceeded::instructors(),
            default => null,
        };
    }
}
