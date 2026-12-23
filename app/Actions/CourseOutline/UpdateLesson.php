<?php

declare(strict_types=1);

namespace App\Actions\CourseOutline;

use App\Domain\Courses\InvalidLessonLink;
use App\Domain\Courses\LessonImageNotUsable;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Audit\ListChanges;
use App\Support\Courses\LessonImages;
use App\Support\Courses\OutlineRecords;
use Illuminate\Support\Facades\DB;

class UpdateLesson
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Change a lesson's fields, its type included (CRS-05, CRS-06). A type
     * other than external link drops the address. A save that changes
     * nothing records nothing. The body is cleaned to an allowed document
     * and may name only images the editor may use (CRS-21).
     *
     * @throws OutlineLimitExceeded
     * @throws InvalidLessonLink
     * @throws InvalidDocument
     * @throws DocumentTooLarge
     * @throws LessonImageNotUsable
     */
    public function handle(User $actor, Organization $organization, Course $course, Lesson $lesson, LessonData $data): Lesson
    {
        return DB::transaction(function () use ($actor, $organization, $course, $lesson, $data): Lesson {
            $course = OutlineRecords::lockCourse($organization, $course);
            $lesson = OutlineRecords::lessonOf($course, $lesson);
            $before = OutlineRecords::lessonSnapshot($lesson);

            $attributes = OutlineRecords::lessonAttributes($data);
            $images = LessonImages::resolve($actor, $organization, $lesson, $attributes['body']);

            $lesson->fill($attributes)->save();
            LessonImages::sync($lesson, $images);

            $changes = ListChanges::between($before, OutlineRecords::lessonSnapshot($lesson), long: OutlineRecords::LESSON_LONG);

            if ($changes !== []) {
                $this->audit->record(
                    $organization,
                    AuditAction::LessonUpdated,
                    AuditSubject::for($lesson),
                    $changes,
                    metadata: ['course_code' => $course->code],
                    actor: $actor,
                );
            }

            return $lesson;
        });
    }
}
