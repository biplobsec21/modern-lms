<?php

declare(strict_types=1);

/*
 * Who may be named for a responsibility: active members holding a
 * permission (openspec: courses, "Owner and instructors").
 */

use App\Enums\MembershipStatus;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Support\Access\MemberRoles;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Users/Support.php';

it('lists active members who hold any of the permissions, through a template or a custom role', function () {
    $organization = Organization::factory()->create();
    $teacher = organizationUser($organization, SystemRole::Teacher, ['name' => 'Tara Teacher']);
    $assessor = organizationUser($organization, SystemRole::Assessor, ['name' => 'Asif Assessor']);
    $learner = organizationUser($organization, SystemRole::Learner, ['name' => 'Lina Learner']);
    $custom = organizationUser($organization, SystemRole::Learner, ['name' => 'Carl Custom']);
    grantRole($custom, $organization, customRole($organization, 'Course writer', [Permission::AuthorCourses]));

    $suspended = organizationUser($organization, SystemRole::Teacher, ['name' => 'Sami Suspended']);
    DB::table('organization_memberships')->where('user_id', $suspended->id)->update(['status' => MembershipStatus::Suspended->value]);

    $elsewhere = organizationUser(Organization::factory()->create(), SystemRole::Teacher, ['name' => 'Ela Elsewhere']);

    $names = fn (Permission ...$permissions) => app(MemberRoles::class)
        ->activeMembersHolding($organization, ...$permissions)
        ->pluck('name')
        ->all();

    expect($names(Permission::AuthorCourses, Permission::ManageCourses))->toBe(['Carl Custom', 'Tara Teacher'])
        ->and($names(Permission::ViewCourses))->toBe(['Asif Assessor', 'Tara Teacher'])
        ->and($names(Permission::ManagePrograms))->toBe([])
        ->and($learner->exists && $elsewhere->exists)->toBeTrue();
});

it('lists a person once however many of their roles hold the permission', function () {
    $organization = Organization::factory()->create();
    $manager = organizationUser($organization, SystemRole::TrainingManager);
    grantRole($manager, $organization, SystemRole::Teacher);

    expect(app(MemberRoles::class)->activeMembersHolding($organization, Permission::ViewCourses, Permission::AuthorCourses))->toHaveCount(1);
});

it('leaves out a person whose membership was removed', function () {
    $organization = Organization::factory()->create();
    $teacher = organizationUser($organization, SystemRole::Teacher);

    // The membership is gone while the role assignment is still there.
    DB::table('organization_memberships')->where('user_id', $teacher->id)->delete();

    expect(app(MemberRoles::class)->activeMembersHolding($organization, Permission::ViewCourses))->toHaveCount(0);
});
