<?php

declare(strict_types=1);

namespace App\Actions\CourseOutline;

use App\Domain\Courses\InvalidLessonLink;
use App\Domain\Courses\LessonImageNotUsable;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Domain\Courses\OutlineRules;
use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Audit\ListChanges;
use App\Support\Courses\LessonImages;
use App\Support\Courses\LessonRevisions;
use App\Support\Courses\OutlineRecords;
use Illuminate\Support\Facades\DB;

class CreateLesson
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Add a lesson at the end of a module (CRS-04 to CRS-06). Its body is
     * cleaned to an allowed document and may name only images the author
     * may use (CRS-21).
     *
     * @throws OutlineLimitExceeded
     * @throws InvalidLessonLink
     * @throws InvalidDocument
     * @throws DocumentTooLarge
     * @throws LessonImageNotUsable
     */
    public function handle(User $actor, Organization $organization, Course $course, CourseModule $module, LessonData $data): Lesson
    {
        return DB::transaction(function () use ($actor, $organization, $course, $module, $data): Lesson {
            $course = OutlineRecords::lockCourse($organization, $course);
            $module = OutlineRecords::moduleOf($course, $module);
            $count = Lesson::query()->where('course_module_id', $module->id)->count();

            OutlineRules::assertRoomForLesson($count);

            $attributes = OutlineRecords::lessonAttributes($data);
            $images = LessonImages::resolve($actor, $organization, null, $attributes['body']);

            $lesson = Lesson::query()->create([
                'course_id' => $course->id,
                'course_module_id' => $module->id,
                'position' => $count + 1,
                ...$attributes,
            ]);

            LessonImages::sync($lesson, $images);
            // The first saved state of the lesson (CRS-15).
            LessonRevisions::record($organization, $lesson, $actor);

            $this->audit->record(
                $organization,
                AuditAction::LessonCreated,
                AuditSubject::for($lesson),
                ListChanges::between([], OutlineRecords::lessonSnapshot($lesson), long: OutlineRecords::LESSON_LONG),
                metadata: ['course_code' => $course->code, 'module' => $module->title],
                actor: $actor,
            );

            return $lesson;
        });
    }
}
