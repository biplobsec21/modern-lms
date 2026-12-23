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

class ReturnCourseFromReview
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Send a course back from review with what should change (CRS-08). The
     * note is required and stays in the course's history; the course is
     * open for editing again.
     *
     * @throws CourseMoveNotAllowed
     * @throws CourseNoteMissing
     */
    public function handle(User $actor, Organization $organization, Course $course, ?string $note): Course
    {
        return DB::transaction(function () use ($actor, $organization, $course, $note): Course {
            $course = CourseSteps::lock($organization, $course);
            $note = CourseSteps::note($note);

            $changes = CourseSteps::take($actor, $course, CourseMove::SendBack, $note);

            CourseSteps::closeReview($course);
            $course->save();

            $this->audit->record($organization, AuditAction::CourseSentBack, AuditSubject::for($course), $changes, reason: $note, actor: $actor);

            return $course;
        });
    }
}
