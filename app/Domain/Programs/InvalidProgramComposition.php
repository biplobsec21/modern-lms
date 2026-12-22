<?php

declare(strict_types=1);

namespace App\Domain\Programs;

use App\Domain\DomainException;

/**
 * A program holds one or more courses, each once, and asks for no more
 * electives than it contains (CRS-03).
 */
final class InvalidProgramComposition extends DomainException
{
    public const string NO_COURSES = 'A program needs at least one course.';

    public const string REPEATED_COURSE = 'A course can be in a program only once.';

    public const string UNKNOWN_COURSE = 'Every course must be a course of this organization.';

    public const string TOO_MANY_COURSES = 'A program can have at most :max courses.';

    public const string ELECTIVES = 'The program has :available elective courses, so it cannot ask for :wanted.';

    /**
     * The form field the refusal belongs to.
     */
    public function field(): string
    {
        return $this->getMessage() === self::ELECTIVES ? 'electives_required' : 'courses';
    }

    public static function noCourses(): self
    {
        return new self(self::NO_COURSES);
    }

    public static function repeatedCourse(): self
    {
        return new self(self::REPEATED_COURSE);
    }

    public static function unknownCourse(): self
    {
        return new self(self::UNKNOWN_COURSE);
    }

    public static function tooManyCourses(): self
    {
        return new self(self::TOO_MANY_COURSES, ['max' => ProgramComposition::MAX_COURSES]);
    }

    public static function electives(int $wanted, int $available): self
    {
        return new self(self::ELECTIVES, ['wanted' => $wanted, 'available' => $available]);
    }
}
