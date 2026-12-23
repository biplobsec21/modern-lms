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

class WithdrawCourseReview
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Take back a request for review (CRS-08). A course that was in review
     * is a draft again; a published or suspended course keeps its status.
     * Either way it is open for editing again.
     *
     * @throws CourseMoveNotAllowed
     */
    public function handle(User $actor, Organization $organization, Course $course): Course
    {
        return DB::transaction(function () use ($actor, $organization, $course): Course {
            $course = CourseSteps::lock($organization, $course);

            $changes = CourseSteps::take($actor, $course, CourseMove::Withdraw);

            CourseSteps::closeReview($course);
            $course->save();

            $this->audit->record($organization, AuditAction::CourseReviewWithdrawn, AuditSubject::for($course), $changes, actor: $actor);

            return $course;
        });
    }
}
