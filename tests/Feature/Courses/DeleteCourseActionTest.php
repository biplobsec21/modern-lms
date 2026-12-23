<?php

declare(strict_types=1);

/*
 * Deleting courses (CRS-01; openspec: courses, "Deleting courses";
 * audit-log, "Curriculum changes are audited").
 */

use App\Actions\Courses\DeleteCourse;
use App\Domain\Courses\CourseInUse;
use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\Program;
use App\Models\ProgramCourse;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    ['organization' => $this->organization, 'teacher' => $this->teacher, 'colleague' => $this->colleague] = curriculumOrganization();

    $this->basics = createCourse($this->teacher, $this->organization, [
        'outcomes' => [['id' => null, 'statement' => 'One']], 'tags' => ['Safety'], 'instructors' => [$this->colleague->public_id],
    ]);
});

function deleteCourse(Course $course): void
{
    withinOrganization(test()->organization, fn () => app(DeleteCourse::class)->handle(test()->teacher, test()->organization, $course));
}

it('deletes a course that nothing uses, with its outcomes, links and own prerequisites', function () {
    $advanced = createCourse($this->teacher, $this->organization, ['code' => 'WLD-201', 'prerequisites' => [$this->basics->public_id], 'tags' => ['Safety']]);

    deleteCourse($advanced);

    expect(DB::table('courses')->where('id', $advanced->id)->exists())->toBeFalse()
        ->and(DB::table('course_prerequisites')->count())->toBe(0)
        ->and(DB::table('course_tags')->where('course_id', $advanced->id)->count())->toBe(0)
        // The other course and the shared tag stay.
        ->and(DB::table('courses')->where('id', $this->basics->id)->exists())->toBeTrue()
        ->and(DB::table('tags')->count())->toBe(1);

    deleteCourse($this->basics);

    expect(DB::table('course_outcomes')->count())->toBe(0)
        ->and(DB::table('course_instructors')->count())->toBe(0);

    $entries = auditEntries($this->organization, AuditAction::CourseDeleted);

    expect($entries)->toHaveCount(2)
        ->and($entries->last()->subject_label)->toBe('WLD-101 Welding Basics')
        ->and($entries->last()->actor_id)->toBe($this->teacher->id);
});

it('refuses while another course requires it, and says which', function () {
    createCourse($this->teacher, $this->organization, ['title' => 'Advanced Welding', 'code' => 'WLD-201', 'prerequisites' => [$this->basics->public_id]]);

    expect(fn () => deleteCourse($this->basics))
        ->toThrow(function (CourseInUse $exception) {
            expect($exception->getMessage())->toBe('Another course requires this course: :courses. Remove that prerequisite first.')
                ->and($exception->replacements())->toBe(['courses' => 'WLD-201']);
        });

    expect(DB::table('courses')->where('id', $this->basics->id)->exists())->toBeTrue()
        ->and(DB::table('course_outcomes')->count())->toBe(1)
        ->and(auditEntries($this->organization, AuditAction::CourseDeleted))->toHaveCount(0);
});

it('refuses while a program contains it, and names the program', function () {
    $program = Program::factory()->create(['organization_id' => $this->organization->id, 'title' => 'Certificate in Welding', 'owner_id' => $this->teacher->id]);
    withinOrganization($this->organization, fn () => ProgramCourse::query()->create(['program_id' => $program->id, 'course_id' => $this->basics->id, 'position' => 1, 'required' => true]));

    expect(fn () => deleteCourse($this->basics))
        ->toThrow(function (CourseInUse $exception) {
            expect($exception->replacements())->toBe(['programs' => 'Certificate in Welding']);
        });

    expect(DB::table('courses')->where('id', $this->basics->id)->exists())->toBeTrue()
        ->and(auditEntries($this->organization, AuditAction::CourseDeleted))->toHaveCount(0);
});

it('deletes the course\'s modules and lessons with it', function () {
    $module = CourseModule::factory()->create(['course_id' => $this->basics->id]);
    Lesson::factory()->count(2)->create(['course_module_id' => $module->id]);

    deleteCourse($this->basics);

    expect(DB::table('courses')->where('id', $this->basics->id)->exists())->toBeFalse()
        ->and(DB::table('course_modules')->count())->toBe(0)
        ->and(DB::table('lessons')->count())->toBe(0);
});
