<?php

declare(strict_types=1);

namespace App\Actions\CourseOutline;

use App\Domain\Courses\OutlineLimitExceeded;
use App\Domain\Courses\OutlineRules;
use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Audit\ListChanges;
use App\Support\Courses\OutlineRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateModule
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Add a module at the end of the course (CRS-04).
     *
     * @throws OutlineLimitExceeded
     */
    public function handle(User $actor, Organization $organization, Course $course, string $title, ?string $summary = null): CourseModule
    {
        return DB::transaction(function () use ($actor, $organization, $course, $title, $summary): CourseModule {
            $course = OutlineRecords::lockCourse($organization, $course);
            $count = CourseModule::query()->where('course_id', $course->id)->count();

            OutlineRules::assertRoomForModule($count);

            $summary = trim((string) $summary);

            $module = CourseModule::query()->create([
                'course_id' => $course->id,
                'position' => $count + 1,
                'title' => Str::squish($title),
                'summary' => $summary === '' ? null : $summary,
            ]);

            $this->audit->record(
                $organization,
                AuditAction::CourseModuleCreated,
                AuditSubject::for($module),
                ListChanges::between([], OutlineRecords::moduleSnapshot($module), long: OutlineRecords::MODULE_LONG),
                metadata: ['course_code' => $course->code],
                actor: $actor,
            );

            return $module;
        });
    }
}
