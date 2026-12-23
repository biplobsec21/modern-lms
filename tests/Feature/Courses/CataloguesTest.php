<?php

declare(strict_types=1);

/*
 * The curriculum permissions and audit actions (openspec: courses, "Viewing
 * courses", "Creating courses"; programs, "Managing programs"; audit-log,
 * "Curriculum changes are audited").
 */

use App\Enums\AuditAction;
use App\Enums\AuditActionGroup;
use App\Enums\Permission;
use App\Enums\PermissionGroup;
use App\Enums\SystemRole;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Program;
use App\Support\Audit\AuditSubject;

it('gives each curriculum permission to exactly its templates', function (Permission $permission, array $templates) {
    expect($permission->heldBy())->toBe($templates)
        ->and($permission->group())->toBe(PermissionGroup::Curriculum)
        ->and($permission->isSeparate())->toBeFalse();

    foreach (SystemRole::cases() as $role) {
        $held = roleTemplate($role)->permissions->pluck('name')->contains($permission->value);

        expect($held)->toBe(in_array($role, $templates, true), "{$role->value} and {$permission->value}");
    }
})->with([
    'view courses' => [Permission::ViewCourses, [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager, SystemRole::Teacher, SystemRole::Assessor]],
    'author courses' => [Permission::AuthorCourses, [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager, SystemRole::Teacher]],
    'manage courses' => [Permission::ManageCourses, [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager]],
    'publish courses' => [Permission::PublishCourses, [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager]],
    'manage programs' => [Permission::ManagePrograms, [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager]],
]);

it('keeps the curriculum out of a support visit', function () {
    expect(array_intersect(
        array_map(fn (Permission $permission) => $permission->value, Permission::supportViewSet()),
        ['course:view', 'course:author', 'course:manage', 'course:publish', 'program:manage'],
    ))->toBe([]);
});

it('files every curriculum action in the organization\'s history', function () {
    $actions = AuditActionGroup::Curriculum->actions();

    // Nine for courses, categories and programs; seven for the outline;
    // nine for the lifecycle; six for the resource library.
    expect($actions)->toHaveCount(31)
        ->and(AuditActionGroup::forOrganizations())->toContain(AuditActionGroup::Curriculum);

    foreach ($actions as $action) {
        expect($action->isPlatform())->toBeFalse($action->value);
    }

    expect(AuditAction::CourseCategoryRenamed->value)->toBe('course_category.renamed');
});

it('names a course and a program by code and title, and a category by name', function () {
    $course = Course::factory()->create(['code' => 'WLD-101', 'title' => 'Welding Basics']);
    $program = Program::factory()->create(['code' => 'CW-1', 'title' => 'Certificate in Welding']);
    $category = CourseCategory::factory()->create(['name' => 'Construction']);

    expect(AuditSubject::for($course))->toMatchObject(['type' => 'course', 'publicId' => $course->public_id, 'label' => 'WLD-101 Welding Basics'])
        ->and(AuditSubject::for($program))->toMatchObject(['type' => 'program', 'label' => 'CW-1 Certificate in Welding'])
        ->and(AuditSubject::for($category))->toMatchObject(['type' => 'course_category', 'label' => 'Construction']);
});
