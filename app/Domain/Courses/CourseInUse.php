<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * A course that a program contains, or that another course requires, is
 * not deleted (CRS-01).
 */
final class CourseInUse extends DomainException
{
    public static function byPrograms(string $programs): self
    {
        return new self('This course is in a program: :programs. Remove it from there first.', ['programs' => $programs]);
    }

    public static function byCourses(string $courses): self
    {
        return new self('Another course requires this course: :courses. Remove that prerequisite first.', ['courses' => $courses]);
    }
}
