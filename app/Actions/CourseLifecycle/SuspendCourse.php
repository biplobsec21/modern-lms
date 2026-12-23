<?php

declare(strict_types=1);

namespace App\Actions\CourseLifecycle;

use App\Domain\Courses\CourseMoveNotAllowed;
use App\Domain\Courses\CourseNoteMissing;
use App\Enums\AuditAction;
use App\Enums\CourseMove;
use App\Models\Course;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Courses\CourseSteps;
use Illuminate\Support\Facades\DB;

class SuspendCourse
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Take a published course away from learners for now (CRS-01, CRS-08).
     * This is how a course is unpublished: its versions are kept and it
     * stays open for editing. The reason is required.
     *
     * @throws CourseMoveNotAllowed
     * @throws CourseNoteMissing
     */
    public function handle(User $actor, Organization $organization, Course $course, ?string $reason): Course
    {
        return DB::transaction(function () use ($actor, $organization, $course, $reason): Course {
            $course = CourseSteps::lock($organization, $course);
            $reason = CourseSteps::note($reason);

            $changes = CourseSteps::take($actor, $course, CourseMove::Suspend, $reason);

            $this->audit->record($organization, AuditAction::CourseSuspended, AuditSubject::for($course), $changes, reason: $reason, actor: $actor);

            return $course;
        });
    }
}
