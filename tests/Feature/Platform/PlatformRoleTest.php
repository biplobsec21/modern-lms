<?php

declare(strict_types=1);

use App\Enums\PlatformRole;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;

/*
 * Platform roles are held on the user, apart from organization roles, and
 * cannot be set through any request (ROL-12).
 */

it('cannot be set through a profile update', function () {
    $user = User::factory()->inOrganization()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Still Ordinary',
            'platform_role' => PlatformRole::Administrator->value,
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->name)->toBe('Still Ordinary')
        ->and($user->platform_role)->toBeNull()
        ->and($user->isPlatformStaff())->toBeFalse();
});

it('is not mass assignable', function () {
    $user = new User(['name' => 'X', 'platform_role' => 'administrator']);

    expect($user->platform_role)->toBeNull();
});

it('gives no organization permission', function () {
    $organization = Organization::factory()->create();
    $admin = User::factory()->platformAdministrator()->create();

    expect($admin->isPlatformAdministrator())->toBeTrue()
        ->and(app(Access::class)->permissionsIn($admin, $organization))->toBe([])
        ->and($admin->activeMembershipIn($organization))->toBeNull();
});

it('adds nothing to the permissions of a member who is also platform staff', function () {
    $organization = Organization::factory()->create();
    $staff = User::factory()->platformStaff()->create();
    $organization->addMember($staff, SystemRole::Teacher);

    expect(app(Access::class)->permissionsIn($staff, $organization))
        ->toEqualCanonicalizing(SystemRole::Teacher->permissions());
});
