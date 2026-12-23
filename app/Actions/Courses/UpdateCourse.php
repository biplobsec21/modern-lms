<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Domain\DomainException;
use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Audit\ListChanges;
use App\Support\Courses\CourseRecords;
use Illuminate\Support\Facades\DB;

class UpdateCourse
{
    public function __construct(
        private readonly CourseRecords $records,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Change a course's details, people and lists (CRS-01, CRS-02). One
     * audit entry holds what changed; a save that changes nothing records
     * nothing. The owner stays unless the data names another.
     *
     * @throws DomainException
     */
    public function handle(User $actor, Organization $organization, Course $course, CourseData $data): Course
    {
        return CourseRecords::translatingCodeRace(fn () => DB::transaction(function () use ($actor, $organization, $course, $data): Course {
            $course = Course::query()
                ->where('organization_id', $organization->id)
                ->whereKey($course->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Not while it is in review, archived or retired (CRS-08).
            $course->lifecycle()->assertOpenForEditing();

            $before = CourseRecords::snapshot($course);

            $course->fill($this->records->attributes($organization, $data, $course));

            if ($data->owner !== null) {
                $course->owner_id = $this->records->owner($organization, $data->owner, $course->owner)->id;
            }

            $course->save();

            $this->records->syncOutcomes($course, $data->outcomes);
            $this->records->syncTags($course, $data->tags);
            $this->records->syncPrerequisites($course, $data->prerequisites);
            if ($data->instructors !== null) {
                $this->records->syncInstructors($organization, $course, $data->instructors);
            }

            $changes = ListChanges::between($before, CourseRecords::snapshot($course), CourseRecords::LISTS, CourseRecords::LONG);

            if ($changes !== []) {
                $this->audit->record($organization, AuditAction::CourseUpdated, AuditSubject::for($course), $changes, actor: $actor);
            }

            return $course;
        }));
    }
}
