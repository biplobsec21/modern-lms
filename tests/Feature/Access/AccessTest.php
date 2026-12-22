<?php

declare(strict_types=1);

use App\Enums\MembershipStatus;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Access\MemberRoles;

/*
 * The one answer to "may this person do this here" (ROL-08, ROL-09):
 * membership first, then the permissions of the roles held there.
 */

it('answers from the roles held in that organization only', function () {
    $alpha = Organization::factory()->create();
    $bravo = Organization::factory()->create();
    $user = User::factory()->create();

    $alpha->addMember($user, SystemRole::Administrator);
    $bravo->addMember($user, SystemRole::Learner);

    $access = app(Access::class);

    expect($access->allows($user, Permission::CreateUser, $alpha))->toBeTrue()
        ->and($access->allows($user, Permission::CreateUser, $bravo))->toBeFalse()
        ->and($access->permissionsIn($user, $bravo))->toBe([]);
});

it('gives nothing without an active membership, whatever roles remain', function () {
    $organization = Organization::factory()->create();
    $user = User::factory()->create();
    $organization->addMember($user, SystemRole::Administrator, MembershipStatus::Suspended);

    expect(app(Access::class)->permissionsIn($user, $organization))->toBe([])
        ->and(app(Access::class)->isOwner($user, $organization))->toBeFalse();
});

it('combines the permissions of every role held', function () {
    $organization = Organization::factory()->create();
    $user = User::factory()->create();
    // A template that holds no permission of its own.
    $organization->addMember($user, SystemRole::Learner);

    grantRole($user, $organization, customRole($organization, 'Auditor', [Permission::ViewAudit]));
    grantRole($user, $organization, customRole($organization, 'Registrar', [Permission::ViewUsers, Permission::CreateUser]));

    expect(app(Access::class)->permissionsIn($user, $organization))
        ->toBe([Permission::ViewUsers, Permission::CreateUser, Permission::ViewAudit]);
});

it('sees a grant or revoke made earlier in the same process', function () {
    $organization = Organization::factory()->create();
    $user = User::factory()->create();
    $organization->addMember($user, SystemRole::Learner);

    $access = app(Access::class);
    expect($access->allows($user, Permission::ViewAudit, $organization))->toBeFalse();

    $auditor = grantRole($user, $organization, customRole($organization, 'Auditor', [Permission::ViewAudit]));
    expect($access->allows($user, Permission::ViewAudit, $organization))->toBeTrue();

    app(MemberRoles::class)->revoke($organization, $user, $auditor);
    expect($access->allows($user, Permission::ViewAudit, $organization))->toBeFalse();
});

it('denies and reports a permission key outside the catalogue', function () {
    $organization = Organization::factory()->create();
    $owner = User::factory()->inOrganization($organization)->create();

    expect(app(Access::class)->allowsKey($owner, 'everything:do', $organization))->toBeFalse()
        ->and(app(Access::class)->allowsKey($owner, 'audit:view', $organization))->toBeTrue();
});

it('shares the permission keys of the current organization with every page', function () {
    $organization = Organization::factory()->create();
    $admin = User::factory()->inOrganization($organization, SystemRole::Administrator)->create();
    $learner = User::factory()->inOrganization($organization, SystemRole::Learner)->create();

    $this->withoutVite()->actingAs($admin)->get(route('dashboard', $organization))
        ->assertInertia(fn ($page) => $page->where('permissions', array_map(
            fn (Permission $permission) => $permission->value,
            SystemRole::Administrator->permissions(),
        )));

    $this->withoutVite()->actingAs($learner)->get(route('dashboard', $organization))
        ->assertInertia(fn ($page) => $page->where('permissions', []));
});
