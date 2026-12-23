<?php

declare(strict_types=1);

namespace App\Actions\CourseLifecycle;

use App\Domain\Courses\CourseMoveNotAllowed;
use App\Domain\Courses\CourseNotReady;
use App\Domain\Courses\NothingToPublish;
use App\Enums\AuditAction;
use App\Enums\CourseMove;
use App\Models\Course;
use App\Models\CourseVersion;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Courses\CourseSteps;
use App\Support\Courses\CourseVersions;
use Illuminate\Support\Facades\DB;

class PublishCourse
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Publish a course (CRS-01, CRS-08, CRS-09): copy the working copy into
     * the next version and make it the course's latest. A draft or a course
     * in review becomes published; a suspended course stays suspended, so
     * a correction can be published before the course is resumed. An open
     * review is closed as approved.
     *
     * Refused when the course does not pass the publication checks, and
     * when nothing has changed since the latest version.
     *
     * @throws CourseMoveNotAllowed
     * @throws CourseNotReady
     * @throws NothingToPublish
     */
    public function handle(User $actor, Organization $organization, Course $course, ?string $note = null): CourseVersion
    {
        return DB::transaction(function () use ($actor, $organization, $course, $note): CourseVersion {
            $course = CourseSteps::lock($organization, $course);
            $note = CourseSteps::note($note);

            $course->lifecycle()->next(CourseMove::Publish);

            $snapshot = CourseSteps::publishable($organization, $course);
            $version = CourseVersions::write($organization, $course, $snapshot, $actor, $note);

            $changes = CourseSteps::take($actor, $course, CourseMove::Publish, $note, $version);

            CourseSteps::closeReview($course);
            $course->forceFill(['latest_version_id' => $version->id])->save();

            $this->audit->record(
                $organization,
                AuditAction::CoursePublished,
                AuditSubject::for($course),
                $changes,
                reason: $note,
                metadata: ['version' => $version->number],
                actor: $actor,
            );

            return $version;
        });
    }
}
