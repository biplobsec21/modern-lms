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

class CreateCourse
{
    public function __construct(
        private readonly CourseRecords $records,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Add a draft course to the organization (CRS-01, CRS-02). The actor
     * owns it unless the data names another eligible member; whether the
     * actor may name someone else is the policy's question.
     *
     * @throws DomainException
     */
    public function handle(User $actor, Organization $organization, CourseData $data): Course
    {
        return CourseRecords::translatingCodeRace(fn () => DB::transaction(function () use ($actor, $organization, $data): Course {
            $course = Course::query()->create([
                'organization_id' => $organization->id,
                ...$this->records->attributes($organization, $data),
                'owner_id' => $this->records->owner($organization, $data->owner, $actor)->id,
            ]);

            $this->records->syncOutcomes($course, $data->outcomes);
            $this->records->syncTags($course, $data->tags);
            $this->records->syncPrerequisites($course, $data->prerequisites);
            $this->records->syncInstructors($organization, $course, $data->instructors ?? []);

            $this->audit->record(
                $organization,
                AuditAction::CourseCreated,
                AuditSubject::for($course),
                ListChanges::between([], CourseRecords::snapshot($course), CourseRecords::LISTS, CourseRecords::LONG),
                actor: $actor,
            );

            return $course;
        }));
    }
}
