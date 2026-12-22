<?php

declare(strict_types=1);

namespace App\Domain\Programs;

/**
 * What a program may be made of (CRS-03), on plain values: one or more
 * courses, each once, and a number of electives to complete that the
 * program actually contains.
 */
final class ProgramComposition
{
    public const int MAX_COURSES = 50;

    public const int MAX_OUTCOMES = 30;

    /**
     * @param  list<array{id: string, required: bool}>  $courses  in order
     *
     * @throws InvalidProgramComposition
     */
    public static function assertValid(array $courses, int $electivesRequired): void
    {
        if ($courses === []) {
            throw InvalidProgramComposition::noCourses();
        }

        if (count($courses) > self::MAX_COURSES) {
            throw InvalidProgramComposition::tooManyCourses();
        }

        $ids = array_map(fn (array $course): string => $course['id'], $courses);

        if (count(array_unique($ids)) !== count($ids)) {
            throw InvalidProgramComposition::repeatedCourse();
        }

        $electives = count(array_filter($courses, fn (array $course): bool => ! $course['required']));

        if ($electivesRequired < 0 || $electivesRequired > $electives) {
            throw InvalidProgramComposition::electives($electivesRequired, $electives);
        }
    }
}
