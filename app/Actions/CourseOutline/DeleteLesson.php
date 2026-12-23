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

class DeleteLesson
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Delete a lesson (CRS-04). The other lessons of its module keep their
     * order.
     */
    public function handle(User $actor, Organization $organization, Course $course, Lesson $lesson): void
    {
        DB::transaction(function () use ($actor, $organization, $course, $lesson): void {
            $course = OutlineRecords::lockCourse($organization, $course);
            $lesson = OutlineRecords::lessonOf($course, $lesson);
            $subject = AuditSubject::for($lesson);
            $module = CourseModule::query()->findOrFail($lesson->course_module_id);

            LessonImages::release([$lesson]);
            $lesson->delete();

            OutlineRecords::closeLessonGaps($module);

            $this->audit->record(
                $organization,
                AuditAction::LessonDeleted,
                $subject,
                metadata: ['course_code' => $course->code, 'module' => $module->title],
                actor: $actor,
            );
        });
    }
}
