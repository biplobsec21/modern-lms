<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;

/*
 * The generated permission matrix (ROL-12, TST-03): every system role
 * template against every catalogue permission. A permission added without
 * deciding its holders fails Permission::heldBy() first; a template whose
 * stored permissions drift from the code fails here, naming the pair.
 */

dataset('template permission pairs', function () {
    foreach (SystemRole::cases() as $role) {
        foreach (Permission::cases() as $permission) {
            yield "{$role->value} × {$permission->value}" => [$role, $permission];
        }
    }
});

it('grants a template exactly the permissions the catalogue gives it', function (SystemRole $role, Permission $permission) {
    $organization = Organization::factory()->create();
    $member = User::factory()->inOrganization($organization, $role)->create();

    expect(app(Access::class)->allows($member, $permission, $organization))
        ->toBe(in_array($role, $permission->heldBy(), true), "{$role->value} and {$permission->value}");
})->with('template permission pairs');

it('refuses an administrator who is also a learner every user-administration action on their own record', function () {
    $organization = Organization::factory()->create();
    User::factory()->inOrganization($organization)->create();
    $admin = User::factory()->inOrganization($organization, SystemRole::Administrator)->create();
    grantRole($admin, $organization, SystemRole::Learner);

    foreach (['view', 'manageRoles', 'resetPassword', 'updateMobile'] as $ability) {
        expect($admin->can($ability, [$admin, $organization]))->toBeFalse($ability);
    }

    // The permissions themselves are held.
    expect(app(Access::class)->allows($admin, Permission::ResetUserPassword, $organization))->toBeTrue();
});
