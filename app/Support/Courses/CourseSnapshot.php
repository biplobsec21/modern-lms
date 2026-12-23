<?php

declare(strict_types=1);

namespace App\Support\Courses;

use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Support\RichText\RichText;

/**
 * Everything of a course that a version holds, as one plain array (CRS-09;
 * design decision 3). The same array is checked before publication, copied
 * into the version, and hashed to tell whether the working copy has changed
 * since the latest version.
 *
 * Tags, prerequisites and instructors are not in it: they are how the
 * organization files and staffs a course, not what a learner is taught.
 */
final class CourseSnapshot
{
    /**
     * @return array{
     *     details: array{title: string, code: string, description: string|null, level: string|null, language: string, duration_minutes: int|null, category: string|null, outcomes: list<string>},
     *     modules: list<array{key: string, title: string, summary: string|null, lessons: list<array{key: string, title: string, type: string, estimated_minutes: int|null, objectives: list<string>, body: array<string, mixed>|null, instructor_guidance: string|null, url: string|null}>}>
     * }
     */
    public static function of(Course $course): array
    {
        $course->unsetRelations();

        return [
            'details' => [
                'title' => $course->title,
                'code' => $course->code,
                'description' => self::text($course->description),
                'level' => self::text($course->level),
                'language' => $course->language,
                'duration_minutes' => $course->duration_minutes,
                'category' => $course->category?->name,
                'outcomes' => array_values(array_map(strval(...), $course->outcomes->pluck('statement')->all())),
            ],
            'modules' => array_values($course->modules()->with('lessons')->get()->map(fn (CourseModule $module): array => [
                'key' => $module->public_id,
                'title' => $module->title,
                'summary' => self::text($module->summary),
                'lessons' => array_values($module->lessons->map(fn (Lesson $lesson): array => [
                    'key' => $lesson->public_id,
                    'title' => $lesson->title,
                    'type' => $lesson->type->value,
                    'estimated_minutes' => $lesson->estimated_minutes,
                    'objectives' => $lesson->objectives ?? [],
                    'body' => self::body($lesson),
                    'instructor_guidance' => self::text($lesson->instructor_guidance),
                    'url' => $lesson->url,
                ])->all()),
            ])->all()),
        ];
    }

    /**
     * The same content always gives the same value, whatever the order of
     * the keys inside it; any change in what a version holds gives another.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public static function hash(array $snapshot): string
    {
        return hash('sha256', (string) json_encode(self::sorted($snapshot), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    private static function sorted(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn (mixed $child): mixed => is_array($child) ? self::sorted($child) : $child, $value);
    }

    /**
     * The body as it would be shown. One that can no longer be read counts
     * as no body, as on the lesson page.
     *
     * @return array<string, mixed>|null
     */
    private static function body(Lesson $lesson): ?array
    {
        try {
            return RichText::clean($lesson->body);
        } catch (InvalidDocument|DocumentTooLarge) {
            return null;
        }
    }

    private static function text(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : $value;
    }
}
