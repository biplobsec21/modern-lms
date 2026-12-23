<?php

declare(strict_types=1);

namespace App\Actions\CourseOutline;

use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Courses\LessonImages;
use App\Support\Courses\OutlineRecords;
use Illuminate\Support\Facades\DB;

class DeleteModule
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Delete a module together with its lessons (CRS-04). The remaining
     * modules keep their order. The entry says how many lessons went.
     */
    public function handle(User $actor, Organization $organization, Course $course, CourseModule $module): void
    {
        DB::transaction(function () use ($actor, $organization, $course, $module): void {
            $course = OutlineRecords::lockCourse($organization, $course);
            $module = OutlineRecords::moduleOf($course, $module);
            $subject = AuditSubject::for($module);

            $lessons = Lesson::query()->where('course_module_id', $module->id)->get();
            LessonImages::release($lessons);
            $lessons->each->delete();
            $module->delete();

            OutlineRecords::closeModuleGaps($course);

            $this->audit->record(
                $organization,
                AuditAction::CourseModuleDeleted,
                $subject,
                metadata: ['course_code' => $course->code, 'lessons' => $lessons->count()],
                actor: $actor,
            );
        });
    }
}
