<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Domain\Courses\CourseInUse;
use App\Domain\Courses\CourseNotDeletable;
use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\CourseEvent;
use App\Models\CourseInstructor;
use App\Models\CourseModule;
use App\Models\CourseOutcome;
use App\Models\CoursePrerequisite;
use App\Models\CourseTag;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Courses\LessonImages;
use Illuminate\Support\Facades\DB;

class DeleteCourse
{
    /** How many programs or courses the refusal names. */
    private const int NAMED = 3;

    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Delete a course that was never published, with its outline,
     * outcomes, tag links, instructors, own prerequisites and history
     * (CRS-01, IMP-07). Refused for a course that has a version or an open
     * review, and while a program contains it or another course requires
     * it.
     *
     * @throws CourseNotDeletable
     * @throws CourseInUse
     */
    public function handle(User $actor, Organization $organization, Course $course): void
    {
        DB::transaction(function () use ($actor, $organization, $course): void {
            $course = Course::query()
                ->where('organization_id', $organization->id)
                ->whereKey($course->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Only a course that was never published can go (IMP-07).
            $course->lifecycle()->assertCanBeDeleted();

            $programs = $course->programs()->limit(self::NAMED)->pluck('programs.title')->all();

            if ($programs !== []) {
                throw CourseInUse::byPrograms(implode(', ', $programs));
            }

            $requiredBy = $course->requiredBy()->limit(self::NAMED)->pluck('courses.code')->all();

            if ($requiredBy !== []) {
                throw CourseInUse::byCourses(implode(', ', $requiredBy));
            }

            $subject = AuditSubject::for($course);

            // Images the lessons used go back to the file cleanup first.
            LessonImages::release(Lesson::query()->where('course_id', $course->id)->get());

            // Lessons before modules: a lesson points at its module.
            foreach ([Lesson::class, CourseModule::class, CourseOutcome::class, CourseTag::class, CourseInstructor::class, CoursePrerequisite::class] as $child) {
                $child::query()->where('course_id', $course->id)->get()->each->delete();
            }

            // The history of a course that was never published goes with
            // it. A query, because a history row cannot be deleted one by one.
            CourseEvent::query()->where('course_id', $course->id)->delete();

            $course->delete();

            $this->audit->record($organization, AuditAction::CourseDeleted, $subject, actor: $actor);
        });
    }
}
