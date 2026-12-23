<?php

declare(strict_types=1);

namespace App\Domain\Courses;

/**
 * The rules of a course outline on plain values (CRS-04 to CRS-06): how
 * much it may hold, what a lesson link may be, and what a saved order must
 * name.
 */
final class OutlineRules
{
    public const int MAX_MODULES = 50;

    public const int MAX_LESSONS_PER_MODULE = 100;

    public const int MAX_OBJECTIVES = 5;

    public const int MAX_OBJECTIVE_LENGTH = 300;

    /**
     * @throws OutlineLimitExceeded
     */
    public static function assertRoomForModule(int $current): void
    {
        if ($current >= self::MAX_MODULES) {
            throw OutlineLimitExceeded::modules();
        }
    }

    /**
     * @throws OutlineLimitExceeded
     */
    public static function assertRoomForLesson(int $currentInModule): void
    {
        if ($currentInModule >= self::MAX_LESSONS_PER_MODULE) {
            throw OutlineLimitExceeded::lessons();
        }
    }

    /**
     * @param  list<string>  $objectives
     *
     * @throws OutlineLimitExceeded
     */
    public static function assertObjectives(array $objectives): void
    {
        if (count($objectives) > self::MAX_OBJECTIVES) {
            throw OutlineLimitExceeded::objectives();
        }
    }

    /**
     * A lesson link is a plain web address: http or https, with a host.
     *
     * @throws InvalidLessonLink
     */
    public static function assertLink(?string $url): string
    {
        $url = trim((string) $url);
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw InvalidLessonLink::make();
        }

        return $url;
    }

    /**
     * A saved order names every current module once and every current
     * lesson once, and nothing else. Anything different means the outline
     * changed since the editor loaded it. Lessons may sit under any module
     * of the course.
     *
     * @param  list<string>  $currentModules
     * @param  list<string>  $currentLessons
     * @param  list<array{module: string, lessons: list<string>}>  $order
     *
     * @throws OutlineChanged
     * @throws OutlineLimitExceeded
     */
    public static function assertCompleteOrder(array $currentModules, array $currentLessons, array $order): void
    {
        $modules = array_map(fn (array $entry): string => $entry['module'], $order);
        $lessons = array_merge([], ...array_map(fn (array $entry): array => $entry['lessons'], $order));

        if (! self::sameSet($modules, $currentModules) || ! self::sameSet($lessons, $currentLessons)) {
            throw OutlineChanged::make();
        }

        foreach ($order as $entry) {
            if (count($entry['lessons']) > self::MAX_LESSONS_PER_MODULE) {
                throw OutlineLimitExceeded::lessons();
            }
        }
    }

    /**
     * Same members, each exactly once on both sides.
     *
     * @param  list<string>  $given
     * @param  list<string>  $expected
     */
    private static function sameSet(array $given, array $expected): bool
    {
        if (count($given) !== count(array_unique($given))) {
            return false;
        }

        sort($given);
        sort($expected);

        return $given === $expected;
    }
}
