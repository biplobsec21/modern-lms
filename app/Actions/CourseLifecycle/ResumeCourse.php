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

class ResumeCourse
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Make a suspended course available again, with its latest version
     * (CRS-08).
     *
     * @throws CourseMoveNotAllowed
     */
    public function handle(User $actor, Organization $organization, Course $course, ?string $note = null): Course
    {
        return DB::transaction(function () use ($actor, $organization, $course, $note): Course {
            $course = CourseSteps::lock($organization, $course);
            $note = CourseSteps::note($note);

            $changes = CourseSteps::take($actor, $course, CourseMove::Resume, $note);

            $this->audit->record($organization, AuditAction::CourseResumed, AuditSubject::for($course), $changes, reason: $note, actor: $actor);

            return $course;
        });
    }
}
