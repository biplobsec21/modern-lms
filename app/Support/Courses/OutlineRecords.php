<?php

declare(strict_types=1);

namespace App\Support\Courses;

use App\Actions\CourseOutline\LessonData;
use App\Domain\Courses\CourseNotEditable;
use App\Domain\Courses\InvalidLessonLink;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Domain\Courses\OutlineRules;
use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Enums\LessonType;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\Organization;
use App\Support\RichText\RichText;
use Illuminate\Support\Str;

/**
 * The checks and writes shared by the outline Actions (CRS-04 to CRS-06):
 * the course row as the outline's lock, positions without gaps, and a
 * lesson's fields by type. Runs inside the calling Action's transaction,
 * with the organization selected; the Action records the audit entry.
 */
final class OutlineRecords
{
    /** Lesson snapshot keys audited only as "changed", never with their text. */
    public const array LESSON_LONG = ['body', 'instructor_guidance', 'objectives'];

    /** Module snapshot keys audited only as "changed". */
    public const array MODULE_LONG = ['summary'];

    /**
     * Lock the course row for the rest of the transaction. Every outline
     * write takes this lock first, so two editors cannot interleave, and
     * is refused here when the course is not open for editing: in review,
     * archived or retired (CRS-08).
     *
     * @throws CourseNotEditable
     */
    public static function lockCourse(Organization $organization, Course $course): Course
    {
        $course = Course::query()
            ->where('organization_id', $organization->id)
            ->whereKey($course->id)
            ->lockForUpdate()
            ->firstOrFail();

        $course->lifecycle()->assertOpenForEditing();

        return $course;
    }

    /**
     * The module, re-read inside the course it must belong to.
     */
    public static function moduleOf(Course $course, CourseModule $module): CourseModule
    {
        return CourseModule::query()->where('course_id', $course->id)->whereKey($module->id)->firstOrFail();
    }

    /**
     * The lesson, re-read inside the course it must belong to.
     */
    public static function lessonOf(Course $course, Lesson $lesson): Lesson
    {
        return Lesson::query()->where('course_id', $course->id)->whereKey($lesson->id)->firstOrFail();
    }

    /**
     * The lesson's own columns, after the checks.
     *
     * @return array{title: string, type: LessonType, estimated_minutes: int|null, objectives: list<string>|null, body: array<string, mixed>|null, instructor_guidance: string|null, url: string|null}
     *
     * @throws OutlineLimitExceeded
     * @throws InvalidLessonLink
     * @throws InvalidDocument
     * @throws DocumentTooLarge
     */
    public static function lessonAttributes(LessonData $data): array
    {
        $objectives = array_values(array_filter(
            array_map(fn (string $objective): string => Str::squish($objective), $data->objectives),
            fn (string $objective): bool => $objective !== '',
        ));

        OutlineRules::assertObjectives($objectives);

        return [
            'title' => Str::squish($data->title),
            'type' => $data->type,
            'estimated_minutes' => $data->estimatedMinutes,
            'objectives' => $objectives === [] ? null : $objectives,
            // Cleaned here on saving and again whenever it is shown (CRS-21).
            'body' => RichText::clean($data->body),
            'instructor_guidance' => self::text($data->instructorGuidance),
            // Only an external link lesson keeps an address.
            'url' => $data->type->hasLink() ? OutlineRules::assertLink($data->url) : null,
        ];
    }

    /**
     * Renumber the course's modules from 1, keeping their order.
     */
    public static function closeModuleGaps(Course $course): void
    {
        foreach (CourseModule::query()->where('course_id', $course->id)->orderBy('position')->orderBy('id')->get() as $index => $module) {
            if ($module->position !== $index + 1) {
                $module->fill(['position' => $index + 1])->save();
            }
        }
    }

    /**
     * Renumber the module's lessons from 1, keeping their order.
     */
    public static function closeLessonGaps(CourseModule $module): void
    {
        foreach (Lesson::query()->where('course_module_id', $module->id)->orderBy('position')->orderBy('id')->get() as $index => $lesson) {
            if ($lesson->position !== $index + 1) {
                $lesson->fill(['position' => $index + 1])->save();
            }
        }
    }

    /**
     * @return array{title: string, summary: string}
     */
    public static function moduleSnapshot(CourseModule $module): array
    {
        return ['title' => $module->title, 'summary' => (string) $module->summary];
    }

    /**
     * @return array{title: string, type: string, estimated_minutes: int|null, url: string|null, body: string, instructor_guidance: string, objectives: list<string>}
     */
    public static function lessonSnapshot(Lesson $lesson): array
    {
        return [
            'title' => $lesson->title,
            'type' => $lesson->type->value,
            'estimated_minutes' => $lesson->estimated_minutes,
            'url' => $lesson->url,
            'body' => self::canonical($lesson->body),
            'instructor_guidance' => (string) $lesson->instructor_guidance,
            'objectives' => $lesson->objectives ?? [],
        ];
    }

    /**
     * A document as one string that is the same however its keys are
     * ordered, so the audit can tell whether a body changed without holding
     * its content.
     *
     * @param  array<array-key, mixed>|null  $document
     */
    private static function canonical(?array $document): string
    {
        if ($document === null) {
            return '';
        }

        $sort = function (array &$value) use (&$sort): void {
            if (! array_is_list($value)) {
                ksort($value);
            }

            foreach ($value as &$child) {
                if (is_array($child)) {
                    $sort($child);
                }
            }
        };

        $sort($document);

        return (string) json_encode($document, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function text(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : $value;
    }
}
