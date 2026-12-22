<?php

declare(strict_types=1);

/*
 * The curriculum tables keep every link inside one organization (TEN-06;
 * openspec: courses, "Courses stay within their organization", "Course code
 * is unique within its organization"; programs, "Courses in a program").
 */

use App\Models\Course;
use App\Models\Organization;
use App\Models\Program;
use App\Models\Tag;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->a = Organization::factory()->create();
    $this->b = Organization::factory()->create();
    $this->courseA = Course::factory()->create(['organization_id' => $this->a->id, 'code' => 'WLD-101']);
    $this->courseB = Course::factory()->create(['organization_id' => $this->b->id]);
});

/**
 * @param  array<string, mixed>  $values
 */
function insertLink(string $table, array $values): bool
{
    return DB::table($table)->insert([...$values, 'created_at' => now(), 'updated_at' => now()]);
}

it('refuses a prerequisite that belongs to another organization', function () {
    expect(fn () => insertLink('course_prerequisites', ['organization_id' => $this->a->id, 'course_id' => $this->courseA->id, 'prerequisite_id' => $this->courseB->id]))
        ->toThrow(QueryException::class);
});

it('refuses a course as its own prerequisite', function () {
    expect(fn () => insertLink('course_prerequisites', ['organization_id' => $this->a->id, 'course_id' => $this->courseA->id, 'prerequisite_id' => $this->courseA->id]))
        ->toThrow(QueryException::class);
});

it('refuses a tag link into another organization', function () {
    $tagB = withinOrganization($this->b, fn () => Tag::query()->create(['name' => 'Safety']));

    expect(fn () => insertLink('course_tags', ['organization_id' => $this->a->id, 'course_id' => $this->courseA->id, 'tag_id' => $tagB->id]))
        ->toThrow(QueryException::class);
});

it('refuses a program course that belongs to another organization', function () {
    $program = Program::factory()->create(['organization_id' => $this->a->id]);

    expect(fn () => insertLink('program_courses', ['organization_id' => $this->a->id, 'program_id' => $program->id, 'course_id' => $this->courseB->id, 'position' => 1, 'required' => true]))
        ->toThrow(QueryException::class);
});

it('accepts the same course code in two organizations and refuses it twice in one, ignoring case', function () {
    Course::factory()->create(['organization_id' => $this->b->id, 'code' => 'WLD-101']);

    expect(fn () => Course::factory()->create(['organization_id' => $this->a->id, 'code' => 'wld-101']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('keeps program codes apart from course codes', function () {
    $program = Program::factory()->create(['organization_id' => $this->a->id, 'code' => 'WLD-101']);

    expect($program->exists)->toBeTrue();

    expect(fn () => Program::factory()->create(['organization_id' => $this->a->id, 'code' => 'wld-101']))
        ->toThrow(UniqueConstraintViolationException::class);
});
