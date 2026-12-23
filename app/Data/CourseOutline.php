<?php

namespace App\Data;

use App\Domain\Courses\OutlineRules;
use App\Domain\Files\FilePurpose;
use App\Enums\LessonType;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;

/**
 * A course's outline as pages see it (CRS-04): modules in order, each with
 * its lessons, plus the totals. Lessons carry only what a list needs; the
 * lesson page has its own data.
 */
final class CourseOutline
{
    /**
     * @return array{
     *     modules: list<array{id: string, title: string, summary: string|null, lockVersion: int, changedAt: string|null, lessons: list<array{id: string, title: string, type: array{value: string, label: string}, estimatedMinutes: int|null}>}>,
     *     lessonCount: int, totalMinutes: int
     * }
     */
    public static function for(Course $course): array
    {
        $modules = $course->modules()->with('lessons')->get();
        $lessons = $modules->flatMap(fn (CourseModule $module) => $module->lessons);

        return [
            'modules' => array_values($modules->map(fn (CourseModule $module): array => [
                'id' => $module->public_id,
                'title' => $module->title,
                'summary' => $module->summary,
                // For the rename dialog (openspec: edit-conflicts).
                'lockVersion' => $module->lock_version,
                'changedAt' => $module->updated_at?->toIso8601String(),
                'lessons' => array_values($module->lessons->map(fn (Lesson $lesson): array => [
                    'id' => $lesson->public_id,
                    'title' => $lesson->title,
                    'type' => self::type($lesson->type),
                    'estimatedMinutes' => $lesson->estimated_minutes,
                ])->all()),
            ])->all()),
            'lessonCount' => $lessons->count(),
            'totalMinutes' => (int) $lessons->sum('estimated_minutes'),
        ];
    }

    /**
     * @return array{value: string, label: string}
     */
    public static function type(LessonType $type): array
    {
        return ['value' => $type->value, 'label' => __($type->label())];
    }

    /**
     * What the builder and the lesson form may offer.
     *
     * @return array{modules: int, lessonsPerModule: int, objectives: int, objectiveLength: int}
     */
    public static function limits(): array
    {
        return [
            'modules' => OutlineRules::MAX_MODULES,
            'lessonsPerModule' => OutlineRules::MAX_LESSONS_PER_MODULE,
            'objectives' => OutlineRules::MAX_OBJECTIVES,
            'objectiveLength' => OutlineRules::MAX_OBJECTIVE_LENGTH,
        ];
    }

    /**
     * What the lesson editor may offer: the languages a run of text can be
     * marked as, and what an image upload accepts. The server checks both
     * again.
     *
     * @return array{
     *     languages: list<array{code: string, label: string}>,
     *     image: array{maxBytes: int, maxDimension: int, maxCount: int, types: list<string>, typesLabel: string}
     * }
     */
    public static function editor(): array
    {
        $languages = (array) config('lms.course_languages');
        $purpose = FilePurpose::LessonImage;

        return [
            'languages' => array_map(
                fn (string $code): array => ['code' => $code, 'label' => (string) $languages[$code]],
                array_map(strval(...), array_keys($languages)),
            ),
            'image' => [
                'maxBytes' => $purpose->maxBytes(),
                'maxDimension' => $purpose->maxDimension(),
                'maxCount' => OutlineRules::MAX_IMAGES_PER_LESSON,
                'types' => array_values(array_unique($purpose->allowedTypes())),
                'typesLabel' => $purpose->typesLabel(),
            ],
        ];
    }

    /**
     * @return list<array{value: string, label: string, activity: bool, hasLink: bool}>
     */
    public static function lessonTypes(): array
    {
        return array_map(fn (LessonType $type): array => [
            ...self::type($type),
            'activity' => $type->isActivity(),
            'hasLink' => $type->hasLink(),
        ], LessonType::cases());
    }

    /**
     * The course as the outline pages name it.
     *
     * @return array{id: string, code: string, title: string}
     */
    public static function course(Course $course): array
    {
        return ['id' => $course->public_id, 'code' => $course->code, 'title' => $course->title];
    }
}
