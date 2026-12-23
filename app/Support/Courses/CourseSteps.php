<?php

declare(strict_types=1);

namespace App\Support\Courses;

use App\Domain\Courses\CourseMoveNotAllowed;
use App\Domain\Courses\CourseNoteMissing;
use App\Domain\Courses\CourseNotReady;
use App\Domain\Courses\NothingToPublish;
use App\Enums\CourseEventType;
use App\Enums\CourseMove;
use App\Models\Course;
use App\Models\CourseEvent;
use App\Models\CourseVersion;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * What every lifecycle Action does the same way (CRS-08; design decision
 * 5): lock the course, ask whether the move is allowed, write the new
 * status and the history row. Runs inside the Action's transaction; the
 * Action records the audit entry.
 */
final class CourseSteps
{
    /**
     * Lock the course row for the rest of the transaction and read it as
     * it is now.
     */
    public static function lock(Organization $organization, Course $course): Course
    {
        return Course::query()
            ->where('organization_id', $organization->id)
            ->whereKey($course->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Write the status the move leads to and add it to the course's
     * history. Returns the status before and after, for the audit entry.
     *
     * @return array{status: array{from: string, to: string}}
     *
     * @throws CourseMoveNotAllowed
     * @throws CourseNoteMissing
     */
    public static function take(User $actor, Course $course, CourseMove $move, ?string $note = null, ?CourseVersion $version = null): array
    {
        $from = $course->status;
        $to = $course->lifecycle()->next($move);

        if ($move->needsNote() && $note === null) {
            throw CourseNoteMissing::make();
        }

        $course->forceFill(['status' => $to])->save();

        CourseEvent::query()->create([
            'organization_id' => $course->organization_id,
            'course_id' => $course->id,
            'type' => CourseEventType::from($move->value),
            'actor_id' => $actor->id,
            'note' => $note,
            'from_status' => $from,
            'to_status' => $to,
            'course_version_id' => $version?->id,
            'created_at' => now(),
        ]);

        return ['status' => ['from' => $from->value, 'to' => $to->value]];
    }

    /**
     * The working copy as a snapshot, once it is known to pass the checks
     * and to differ from the latest version.
     *
     * @return array{details: array<string, mixed>, modules: list<array<string, mixed>>}
     *
     * @throws CourseNotReady
     * @throws NothingToPublish
     */
    public static function publishable(Organization $organization, Course $course): array
    {
        $snapshot = CourseSnapshot::of($course);

        if ($course->latestVersion?->content_hash === CourseSnapshot::hash($snapshot)) {
            throw NothingToPublish::make();
        }

        $report = PublicationCheck::for($organization, $course, $snapshot);

        if (! $report->isReady()) {
            throw new CourseNotReady($report);
        }

        return $snapshot;
    }

    /**
     * Close the open review, if there is one.
     */
    public static function closeReview(Course $course): void
    {
        $course->forceFill(['review_requested_by' => null, 'review_requested_at' => null, 'review_note' => null]);
    }

    public static function note(?string $note): ?string
    {
        $note = Str::squish((string) $note);

        return $note === '' ? null : $note;
    }
}
