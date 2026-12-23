<?php

declare(strict_types=1);

namespace App\Actions\CourseLifecycle;

use App\Domain\Courses\CourseMoveNotAllowed;
use App\Domain\Courses\CourseNotReady;
use App\Domain\Courses\NothingToPublish;
use App\Enums\AuditAction;
use App\Enums\CourseMove;
use App\Models\Course;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Courses\CourseSteps;
use Illuminate\Support\Facades\DB;

class SubmitCourseForReview
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Ask for a course to be reviewed and published (CRS-08). Allowed for a
     * draft, and for a published or suspended course whose working copy
     * has changed; the course must pass the publication checks. From here
     * until the review is decided or withdrawn the course cannot be edited.
     *
     * @throws CourseMoveNotAllowed
     * @throws CourseNotReady
     * @throws NothingToPublish
     */
    public function handle(User $actor, Organization $organization, Course $course, ?string $note = null): Course
    {
        return DB::transaction(function () use ($actor, $organization, $course, $note): Course {
            $course = CourseSteps::lock($organization, $course);
            $note = CourseSteps::note($note);

            // Whether the move exists comes first, so a course that is
            // already in review is told that and not what it lacks.
            $course->lifecycle()->next(CourseMove::Submit);
            CourseSteps::publishable($organization, $course);

            $changes = CourseSteps::take($actor, $course, CourseMove::Submit, $note);

            $course->forceFill([
                'review_requested_by' => $actor->id,
                'review_requested_at' => now(),
                'review_note' => $note,
            ])->save();

            $this->audit->record($organization, AuditAction::CourseSubmittedForReview, AuditSubject::for($course), $changes, reason: $note, actor: $actor);

            return $course;
        });
    }
}
