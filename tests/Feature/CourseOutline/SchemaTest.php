<?php

declare(strict_types=1);

/*
 * The outline tables keep a lesson's module inside the lesson's course and
 * organization (TEN-06; openspec: course-outline, "Modules and lessons stay
 * within their course and organization").
 */

use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->organization = Organization::factory()->create();
    $this->course = Course::factory()->create(['organization_id' => $this->organization->id]);
    $this->module = CourseModule::factory()->create(['course_id' => $this->course->id]);
});

/**
 * @param  array<string, mixed>  $values
 */
function insertLesson(array $values): bool
{
    return DB::table('lessons')->insert([
        'public_id' => (string) Str::ulid(), 'position' => 1, 'title' => 'Probe', 'type' => 'text',
        'created_at' => now(), 'updated_at' => now(), ...$values,
    ]);
}

it('follows the module for a lesson\'s course and organization in the factory', function () {
    $lesson = Lesson::factory()->create(['course_module_id' => $this->module->id]);

    expect($lesson->course_id)->toBe($this->course->id)
        ->and($lesson->organization_id)->toBe($this->organization->id)
        ->and($this->module->organization_id)->toBe($this->organization->id);
});

it('refuses a lesson whose module belongs to another course', function () {
    $other = Course::factory()->create(['organization_id' => $this->organization->id]);

    expect(fn () => insertLesson(['organization_id' => $this->organization->id, 'course_id' => $other->id, 'course_module_id' => $this->module->id]))
        ->toThrow(QueryException::class);
});

it('refuses a lesson whose course belongs to another organization', function () {
    $elsewhere = Organization::factory()->create();

    expect(fn () => insertLesson(['organization_id' => $elsewhere->id, 'course_id' => $this->course->id, 'course_module_id' => $this->module->id]))
        ->toThrow(QueryException::class);
});

it('accepts a lesson in a module of its own course', function () {
    expect(insertLesson(['organization_id' => $this->organization->id, 'course_id' => $this->course->id, 'course_module_id' => $this->module->id]))->toBeTrue();
});
