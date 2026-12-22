<?php

declare(strict_types=1);

/*
 * Who may see and change a course (CRS-01; openspec: courses, "Viewing
 * courses", "Creating courses", "Editing courses", "Deleting courses",
 * "Owner and instructors").
 */

use App\Models\Course;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    [
        'organization' => $this->organization, 'owner' => $this->owner, 'manager' => $this->manager, 'teacher' => $this->teacher,
        'colleague' => $this->colleague, 'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();

    // The teacher owns it; the colleague instructs it.
    $this->course = createCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id]]);
});

/**
 * @return array<string, bool>
 */
function courseAbilities(User $user, Course $course, Organization $organization): array
{
    return withinOrganization($organization, fn () => [
        'viewAny' => Gate::forUser($user)->allows('viewAny', [Course::class, $organization]),
        'view' => Gate::forUser($user)->allows('view', [$course, $organization]),
        'create' => Gate::forUser($user)->allows('create', [Course::class, $organization]),
        'update' => Gate::forUser($user)->allows('update', [$course, $organization]),
        'assignInstructors' => Gate::forUser($user)->allows('assignInstructors', [$course, $organization]),
        'assignOwner' => Gate::forUser($user)->allows('assignOwner', [Course::class, $organization]),
        'delete' => Gate::forUser($user)->allows('delete', [$course, $organization]),
        'manageCategories' => Gate::forUser($user)->allows('manageCategories', [Course::class, $organization]),
    ]);
}

it('gives each person exactly what the rules allow', function (string $who, array $allowed) {
    $abilities = courseAbilities($this->{$who}, $this->course, $this->organization);

    expect(array_keys(array_filter($abilities)))->toBe($allowed);
})->with([
    'the owner of the course, a teacher' => ['teacher', ['viewAny', 'view', 'create', 'update', 'assignInstructors', 'delete']],
    'an instructor of the course, a teacher' => ['colleague', ['viewAny', 'view', 'create', 'update']],
    'a training manager' => ['manager', ['viewAny', 'view', 'create', 'update', 'assignInstructors', 'assignOwner', 'delete', 'manageCategories']],
    'the organization owner' => ['owner', ['viewAny', 'view', 'create', 'update', 'assignInstructors', 'assignOwner', 'delete', 'manageCategories']],
    'an assessor' => ['assessor', ['viewAny', 'view']],
    'a learner' => ['learner', []],
]);

it('lets a teacher view but not change a colleague\'s course', function () {
    $theirs = createCourse($this->colleague, $this->organization, ['code' => 'WLD-102']);

    expect(array_keys(array_filter(courseAbilities($this->teacher, $theirs, $this->organization))))
        ->toBe(['viewAny', 'view', 'create']);
});

it('gives a former member nothing, though they still own the course', function () {
    DB::table('organization_memberships')->where('user_id', $this->teacher->id)->delete();

    expect(array_filter(courseAbilities($this->teacher, $this->course, $this->organization)))->toBe([]);
});

it('never allows a course of another organization', function () {
    ['organization' => $other, 'manager' => $otherManager] = curriculumOrganization('Elsewhere Institute');

    $abilities = withinOrganization($other, fn () => [
        Gate::forUser($otherManager)->allows('view', [$this->course, $other]),
        Gate::forUser($otherManager)->allows('update', [$this->course, $other]),
        Gate::forUser($otherManager)->allows('delete', [$this->course, $other]),
    ]);

    expect($abilities)->toBe([false, false, false]);
});
