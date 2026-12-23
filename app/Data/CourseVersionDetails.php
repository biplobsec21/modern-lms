<?php

declare(strict_types=1);

namespace App\Data;

use App\Domain\RichText\DocumentImages;
use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Models\Course;
use App\Models\CourseVersion;
use App\Models\CourseVersionLesson;
use App\Models\CourseVersionModule;
use App\Models\Organization;
use App\Models\User;
use App\Support\RichText\RichText;

/**
 * A published version of a course as staff read it (CRS-09; openspec:
 * course-versions, "Reading versions"): its details and outline as they
 * were at publication, and one of its lessons. The outline and the lesson
 * have the shape of the working copy's (CourseOutline, LessonDetails), so
 * the same components show both. Staff only: instructor guidance is in it.
 */
final class CourseVersionDetails
{
    /**
     * @return array{id: string, number: int, latest: bool, publishedBy: string, publishedAt: string, note: string|null}
     */
    public static function summary(CourseVersion $version, Course $course): array
    {
        return [
            'id' => $version->public_id,
            'number' => $version->number,
            'latest' => $version->id === $course->latest_version_id,
            'publishedBy' => $version->publisher->name,
            'publishedAt' => $version->published_at->toIso8601String(),
            'note' => $version->note,
        ];
    }

    /**
     * @return array{
     *     title: string, code: string, description: string|null, level: string|null, language: string,
     *     durationMinutes: int|null, category: string|null, outcomes: list<string>
     * }
     */
    public static function details(CourseVersion $version): array
    {
        $languages = (array) config('lms.course_languages');

        return [
            'title' => $version->title,
            'code' => $version->code,
            'description' => $version->description,
            'level' => $version->level,
            'language' => (string) ($languages[$version->language] ?? $version->language),
            'durationMinutes' => $version->duration_minutes,
            'category' => $version->category_name,
            'outcomes' => $version->outcomes,
        ];
    }

    /**
     * @return array{
     *     modules: list<array{id: string, title: string, summary: string|null, lessons: list<array{id: string, title: string, type: array{value: string, label: string}, estimatedMinutes: int|null}>}>,
     *     lessonCount: int, totalMinutes: int
     * }
     */
    public static function outline(CourseVersion $version): array
    {
        $modules = $version->modules()->with('lessons')->get();
        $lessons = $modules->flatMap(fn (CourseVersionModule $module) => $module->lessons);

        return [
            'modules' => array_values($modules->map(fn (CourseVersionModule $module): array => [
                'id' => $module->module_key,
                'title' => $module->title,
                'summary' => $module->summary,
                'lessons' => array_values($module->lessons->map(fn (CourseVersionLesson $lesson): array => [
                    'id' => $lesson->public_id,
                    'title' => $lesson->title,
                    'type' => CourseOutline::type($lesson->type),
                    'estimatedMinutes' => $lesson->estimated_minutes,
                ])->all()),
            ])->all()),
            'lessonCount' => $lessons->count(),
            'totalMinutes' => (int) $lessons->sum('estimated_minutes'),
        ];
    }

    /**
     * The body is cleaned again on its way to the page, like any rich text
     * (CRS-21), and comes with where each of its images stands for this
     * viewer. A version carries no accessibility report: it cannot be
     * edited.
     *
     * @return array{
     *     id: string, title: string, type: array{value: string, label: string}, activity: bool, notice: string|null,
     *     estimatedMinutes: int|null, objectives: list<string>, body: array<string, mixed>|null, images: object, issues: null,
     *     instructorGuidance: string|null, url: string|null, module: array{id: string, title: string}
     * }
     */
    public static function lesson(CourseVersionLesson $lesson, User $viewer, Organization $organization): array
    {
        $notice = $lesson->type->placeholderNotice();
        $body = self::body($lesson);

        return [
            'id' => $lesson->public_id,
            'title' => $lesson->title,
            'type' => CourseOutline::type($lesson->type),
            'activity' => $lesson->type->isActivity(),
            'notice' => $notice === null ? null : (string) __($notice),
            'estimatedMinutes' => $lesson->estimated_minutes,
            'objectives' => $lesson->objectives ?? [],
            'body' => $body,
            'images' => (object) LessonImageStatus::map($viewer, $organization, DocumentImages::ids($body)),
            'issues' => null,
            'instructorGuidance' => $lesson->instructor_guidance,
            'url' => $lesson->url,
            'module' => ['id' => $lesson->module->module_key, 'title' => $lesson->module->title],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function body(CourseVersionLesson $lesson): ?array
    {
        try {
            return RichText::clean($lesson->body);
        } catch (InvalidDocument|DocumentTooLarge $unreadable) {
            report($unreadable);

            return null;
        }
    }
}
