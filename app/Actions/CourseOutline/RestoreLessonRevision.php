<?php

declare(strict_types=1);

namespace App\Actions\CourseOutline;

use App\Domain\Courses\CourseNotEditable;
use App\Domain\Courses\LessonImageNotUsable;
use App\Domain\Courses\RevisionIsCurrent;
use App\Domain\Editing\EditConflict;
use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonRevision;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Courses\LessonSaves;
use App\Support\Courses\OutlineRecords;
use Illuminate\Support\Facades\DB;

class RestoreLessonRevision
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Bring back an earlier saved state of a lesson (CRS-15). It is an
     * ordinary save of that content: the lesson gets a new, newest revision
     * that says where it came from, and every revision in between stays.
     * So it needs the course to be open for editing, and it is refused for
     * an out-of-date copy like any other save.
     *
     * @param  int|null  $lockVersion  the lesson's change counter as the page loaded it
     *
     * @throws CourseNotEditable
     * @throws EditConflict
     * @throws RevisionIsCurrent
     * @throws LessonImageNotUsable
     */
    public function handle(User $actor, Organization $organization, Course $course, Lesson $lesson, LessonRevision $revision, ?int $lockVersion = null): Lesson
    {
        return DB::transaction(function () use ($actor, $organization, $course, $lesson, $revision, $lockVersion): Lesson {
            $course = OutlineRecords::lockCourse($organization, $course);
            $lesson = OutlineRecords::lessonOf($course, $lesson);
            $revision = LessonRevision::query()->where('lesson_id', $lesson->id)->whereKey($revision->id)->firstOrFail();

            if ($revision->number === $lesson->lock_version) {
                throw RevisionIsCurrent::make();
            }

            $changes = LessonSaves::apply($actor, $organization, $lesson, new LessonData(
                title: $revision->title,
                type: $revision->type,
                estimatedMinutes: $revision->estimated_minutes,
                objectives: $revision->objectives ?? [],
                body: $revision->body,
                instructorGuidance: $revision->instructor_guidance,
                url: $revision->url,
                lockVersion: $lockVersion,
            ), restoredFrom: $revision->number);

            // An older revision can hold exactly what the lesson holds now.
            if ($changes === []) {
                throw RevisionIsCurrent::make();
            }

            $this->audit->record(
                $organization,
                AuditAction::LessonUpdated,
                AuditSubject::for($lesson),
                $changes,
                metadata: ['course_code' => $course->code, 'restored_from' => $revision->number],
                actor: $actor,
            );

            return $lesson;
        });
    }
}
