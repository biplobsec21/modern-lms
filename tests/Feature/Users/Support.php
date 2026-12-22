<?php

declare(strict_types=1);

use App\Enums\MembershipStatus;
use App\Enums\PlatformRole;
use App\Enums\SystemRole;
use App\Models\Invitation;
use App\Models\Membership;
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

/**
 * Tie the user to something outside their organization, as one of the
 * "accounts shared beyond the organization".
 */
function shareBeyondOrganization(User $user, string $how): void
{
    $other = Organization::factory()->create(['name' => 'Elsewhere Institute']);

    match ($how) {
        'member of another organization' => $other->addMember($user, SystemRole::Owner),
        'suspended member of another organization' => suspendedMembership($other, $user),
        'invited to another organization' => Invitation::factory()->expiresIn(3)->create([
            'organization_id' => $other->id,
            'invitee_id' => $user->id,
        ]),
        'platform staff' => $user->forceFill(['platform_role' => PlatformRole::Support])->save(),
    };
}

function suspendedMembership(Organization $organization, User $user): void
{
    $organization->addMember($user, SystemRole::Learner);

    withinOrganization($organization, fn () => Membership::query()
        ->where('user_id', $user->id)
        ->update(['status' => MembershipStatus::Suspended->value]));
}
