<?php

declare(strict_types=1);

namespace App\Actions\CourseLifecycle;

use App\Domain\Courses\CourseMoveNotAllowed;
use App\Enums\AuditAction;
use App\Enums\CourseMove;
use App\Models\Course;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Courses\CourseSteps;
use Illuminate\Support\Facades\DB;

class ArchiveCourse
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Put a course away (CRS-01, IMP-06): it can no longer be edited and
     * leaves the course list, and everything it holds is kept. Refused
     * while a review is open.
     *
     * @throws CourseMoveNotAllowed
     */
    public function handle(User $actor, Organization $organization, Course $course, ?string $note = null): Course
    {
        return DB::transaction(function () use ($actor, $organization, $course, $note): Course {
            $course = CourseSteps::lock($organization, $course);
            $note = CourseSteps::note($note);

            $changes = CourseSteps::take($actor, $course, CourseMove::Archive, $note);

            $this->audit->record($organization, AuditAction::CourseArchived, AuditSubject::for($course), $changes, reason: $note, actor: $actor);

            return $course;
        });
    }
}
