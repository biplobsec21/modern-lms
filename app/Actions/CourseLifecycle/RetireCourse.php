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

class RetireCourse
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Withdraw a course for good (CRS-08). Its versions are kept for the
     * learners and credentials that point at them, and it never changes
     * status again. The reason is required.
     *
     * @throws CourseMoveNotAllowed
     * @throws CourseNoteMissing
     */
    public function handle(User $actor, Organization $organization, Course $course, ?string $reason): Course
    {
        return DB::transaction(function () use ($actor, $organization, $course, $reason): Course {
            $course = CourseSteps::lock($organization, $course);
            $reason = CourseSteps::note($reason);

            $changes = CourseSteps::take($actor, $course, CourseMove::Retire, $reason);

            $this->audit->record($organization, AuditAction::CourseRetired, AuditSubject::for($course), $changes, reason: $reason, actor: $actor);

            return $course;
        });
    }
}
