<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;

/**
 * An organization with an owner, an administrator and a member.
 *
 * @return array{organization: Organization, owner: User, admin: User, member: User}
 */
function organizationWithStaff(string $name = 'Acme Training'): array
{
    $organization = Organization::factory()->create(['name' => $name]);

    $people = [];

    foreach (['owner' => SystemRole::Owner, 'admin' => SystemRole::Administrator, 'member' => SystemRole::Learner] as $key => $role) {
        $people[$key] = organizationUser($organization, $role);
    }

    return ['organization' => $organization, ...$people];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function organizationUser(Organization $organization, SystemRole $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);

    $organization->addMember($user, $role);

    return $user;
}
