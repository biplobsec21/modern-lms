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

class RestoreCourse
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Bring an archived course back (CRS-01, IMP-06): as a draft when it
     * was never published, as suspended when it has a version, so that
     * making it available again is a step of its own.
     *
     * @throws CourseMoveNotAllowed
     */
    public function handle(User $actor, Organization $organization, Course $course, ?string $note = null): Course
    {
        return DB::transaction(function () use ($actor, $organization, $course, $note): Course {
            $course = CourseSteps::lock($organization, $course);
            $note = CourseSteps::note($note);

            $changes = CourseSteps::take($actor, $course, CourseMove::Restore, $note);

            $this->audit->record($organization, AuditAction::CourseRestored, AuditSubject::for($course), $changes, reason: $note, actor: $actor);

            return $course;
        });
    }
}
