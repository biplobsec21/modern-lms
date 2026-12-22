<?php

declare(strict_types=1);

use App\Actions\Courses\CourseData;
use App\Actions\Courses\CreateCourse;
use App\Actions\Courses\UpdateCourse;
use App\Enums\SystemRole;
use App\Models\Course;
use App\Models\Organization;
use App\Models\User;

require_once __DIR__.'/../Users/Support.php';

/**
 * An organization with the people the curriculum rules tell apart.
 *
 * @return array{organization: Organization, owner: User, manager: User, teacher: User, colleague: User, assessor: User, learner: User}
 */
function curriculumOrganization(string $name = 'Acme Training'): array
{
    $organization = Organization::factory()->create(['name' => $name]);

    return [
        'organization' => $organization,
        'owner' => organizationUser($organization, SystemRole::Owner, ['name' => 'Olivia Owner']),
        'manager' => organizationUser($organization, SystemRole::TrainingManager, ['name' => 'Mina Manager']),
        'teacher' => organizationUser($organization, SystemRole::Teacher, ['name' => 'Tara Teacher']),
        'colleague' => organizationUser($organization, SystemRole::Teacher, ['name' => 'Colin Colleague']),
        'assessor' => organizationUser($organization, SystemRole::Assessor, ['name' => 'Asif Assessor']),
        'learner' => organizationUser($organization, SystemRole::Learner, ['name' => 'Lina Learner']),
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 */
function courseData(array $overrides = []): CourseData
{
    return new CourseData(...[
        'title' => 'Welding Basics',
        'code' => 'WLD-101',
        ...$overrides,
    ]);
}

/**
 * Create a course through the Action, inside its organization.
 *
 * @param  array<string, mixed>  $overrides
 */
function createCourse(User $actor, Organization $organization, array $overrides = []): Course
{
    return withinOrganization($organization, fn () => app(CreateCourse::class)->handle($actor, $organization, courseData($overrides)));
}

/**
 * Update a course through the Action, inside its organization.
 *
 * @param  array<string, mixed>  $overrides
 */
function updateCourse(User $actor, Organization $organization, Course $course, array $overrides = []): Course
{
    return withinOrganization($organization, fn () => app(UpdateCourse::class)->handle($actor, $organization, $course, courseData($overrides)));
}

/**
 * A course's lists as stored, read inside its organization.
 *
 * @return array{outcomes: list<string>, tags: list<string>, prerequisites: list<string>, instructors: list<string>}
 */
function courseLists(Organization $organization, Course $course): array
{
    return withinOrganization($organization, function () use ($course): array {
        $course = Course::query()->findOrFail($course->id);

        return [
            'outcomes' => $course->outcomes->pluck('statement')->all(),
            'tags' => $course->tags->pluck('name')->all(),
            'prerequisites' => $course->prerequisites->pluck('code')->all(),
            'instructors' => $course->instructors->pluck('name')->all(),
        ];
    });
}
