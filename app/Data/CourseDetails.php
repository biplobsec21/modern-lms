<?php

namespace App\Data;

use App\Models\Course;
use App\Models\CourseOutcome;
use App\Models\Organization;
use App\Models\Program;
use App\Models\Tag;
use App\Models\User;
use App\Support\Courses\CourseRecords;

/**
 * A course as its own page and its edit form see it (CRS-02). People are a
 * public identifier and a name, and only while they are active members: a
 * course whose owner has left has no owner here.
 */
final class CourseDetails
{
    /**
     * @return array{
     *     id: string, code: string, title: string, description: string|null, level: string|null,
     *     language: array{code: string, label: string}, durationMinutes: int|null, status: string,
     *     category: array{id: string, name: string}|null, owner: array{id: string, name: string}|null,
     *     outcomes: list<array{id: string, statement: string}>, tags: list<string>,
     *     prerequisites: list<array{id: string, code: string, title: string}>,
     *     requiredBy: list<array{id: string, code: string, title: string}>,
     *     instructors: list<array{id: string, name: string}>,
     *     programs: list<array{id: string, code: string, title: string}>
     * }
     */
    public static function from(Course $course, Organization $organization): array
    {
        $languages = (array) config('lms.course_languages');
        $instructors = $course->instructors;
        $active = CourseRecords::activeMemberIds($organization, [$course->owner_id, ...$instructors->modelKeys()]);

        return [
            'id' => $course->public_id,
            'code' => $course->code,
            'title' => $course->title,
            'description' => $course->description,
            'level' => $course->level,
            'language' => ['code' => $course->language, 'label' => (string) ($languages[$course->language] ?? $course->language)],
            'durationMinutes' => $course->duration_minutes,
            'status' => __($course->status->label()),
            'category' => $course->category === null ? null : ['id' => $course->category->public_id, 'name' => $course->category->name],
            'owner' => in_array($course->owner_id, $active, true) ? self::person($course->owner) : null,
            'outcomes' => array_values($course->outcomes->map(fn (CourseOutcome $outcome): array => ['id' => $outcome->public_id, 'statement' => $outcome->statement])->all()),
            'tags' => array_values($course->tags->map(fn (Tag $tag): string => $tag->name)->all()),
            'prerequisites' => self::courses($course->prerequisites),
            'requiredBy' => self::courses($course->requiredBy),
            'instructors' => array_values($instructors
                ->filter(fn (User $user): bool => in_array($user->id, $active, true))
                ->map(fn (User $user): array => self::person($user))
                ->all()),
            'programs' => array_values($course->programs->map(fn (Program $program): array => ['id' => $program->public_id, 'code' => $program->code, 'title' => $program->title])->all()),
        ];
    }

    /**
     * @return array{id: string, name: string}
     */
    public static function person(User $user): array
    {
        return ['id' => $user->public_id, 'name' => $user->name];
    }

    /**
     * @param  iterable<Course>  $courses
     * @return list<array{id: string, code: string, title: string}>
     */
    public static function courses(iterable $courses): array
    {
        $rows = [];

        foreach ($courses as $course) {
            $rows[] = ['id' => $course->public_id, 'code' => $course->code, 'title' => $course->title];
        }

        return $rows;
    }
}
