<?php

declare(strict_types=1);

namespace App\Actions\CourseOutline;

use App\Domain\Courses\OutlineChanged;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Domain\Courses\OutlineRules;
use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Courses\OutlineRecords;
use Illuminate\Support\Facades\DB;

class ReorderOutline
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Save a new order of the course's modules and lessons as one change
     * (CRS-04). The order must name every module and every lesson of the
     * course exactly once; otherwise the outline changed in the meantime
     * and nothing is saved. Lessons may move to another module of the same
     * course. An order equal to the stored one records nothing.
     *
     * @param  list<array{module: string, lessons: list<string>}>  $order  by public identifier
     *
     * @throws OutlineChanged
     * @throws OutlineLimitExceeded
     */
    public function handle(User $actor, Organization $organization, Course $course, array $order): void
    {
        DB::transaction(function () use ($actor, $organization, $course, $order): void {
            $course = OutlineRecords::lockCourse($organization, $course);

            $modules = CourseModule::query()->where('course_id', $course->id)->orderBy('position')->get()->keyBy('public_id');
            $lessons = Lesson::query()->where('course_id', $course->id)->get()->keyBy('public_id');

            OutlineRules::assertCompleteOrder(
                array_values($modules->keys()->map(fn (mixed $id): string => (string) $id)->all()),
                array_values($lessons->keys()->map(fn (mixed $id): string => (string) $id)->all()),
                $order,
            );

            $titles = $modules->mapWithKeys(fn (CourseModule $module): array => [$module->id => $module->title]);
            $modulesMoved = [];
            $lessonsMoved = [];
            $lessonsReordered = 0;

            foreach ($order as $index => $entry) {
                /** @var CourseModule $module */
                $module = $modules->get($entry['module']);

                if ($module->position !== $index + 1) {
                    $modulesMoved[] = $module->title;
                    $module->fill(['position' => $index + 1])->save();
                }

                foreach ($entry['lessons'] as $place => $publicId) {
                    /** @var Lesson $lesson */
                    $lesson = $lessons->get($publicId);

                    if ($lesson->course_module_id !== $module->id) {
                        $lessonsMoved[] = ['lesson' => $lesson->title, 'from' => (string) $titles->get($lesson->course_module_id), 'to' => $module->title];
                    } elseif ($lesson->position !== $place + 1) {
                        $lessonsReordered++;
                    }

                    $lesson->fill(['course_module_id' => $module->id, 'position' => $place + 1]);

                    if ($lesson->isDirty()) {
                        $lesson->save();
                    }
                }
            }

            if ($modulesMoved === [] && $lessonsMoved === [] && $lessonsReordered === 0) {
                return;
            }

            $this->audit->record(
                $organization,
                AuditAction::CourseOutlineReordered,
                AuditSubject::for($course),
                metadata: array_filter([
                    'modules_moved' => $modulesMoved,
                    'lessons_moved' => $lessonsMoved,
                    'lessons_reordered' => $lessonsReordered,
                ]),
                actor: $actor,
            );
        });
    }
}
