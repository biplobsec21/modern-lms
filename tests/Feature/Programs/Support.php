<?php

declare(strict_types=1);

use App\Actions\Programs\CreateProgram;
use App\Actions\Programs\ProgramData;
use App\Actions\Programs\UpdateProgram;
use App\Models\Course;
use App\Models\Organization;
use App\Models\Program;
use App\Models\User;

require_once __DIR__.'/../Courses/Support.php';

/**
 * @param  list<array{0: Course, 1: bool}>  $courses  each course with whether it is required
 * @return list<array{id: string, required: bool}>
 */
function programCourseList(array $courses): array
{
    return array_map(fn (array $course): array => ['id' => $course[0]->public_id, 'required' => $course[1]], $courses);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function programData(array $overrides = []): ProgramData
{
    return new ProgramData(...[
        'title' => 'Certificate in Welding',
        'code' => 'CW-1',
        ...$overrides,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createProgram(User $actor, Organization $organization, array $overrides = []): Program
{
    return withinOrganization($organization, fn () => app(CreateProgram::class)->handle($actor, $organization, programData($overrides)));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function updateProgram(User $actor, Organization $organization, Program $program, array $overrides = []): Program
{
    return withinOrganization($organization, fn () => app(UpdateProgram::class)->handle($actor, $organization, $program, programData($overrides)));
}

/**
 * The program's courses as stored: code => required, in order.
 *
 * @return array<string, bool>
 */
function programCourseCodes(Organization $organization, Program $program): array
{
    return withinOrganization($organization, fn () => $program->courseLinks()->with('course')->get()
        ->mapWithKeys(fn ($link) => [$link->course->code => $link->required])
        ->all());
}
