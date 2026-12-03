<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;

/**
 * An organization with an owner, an administrator and a member.
 *
 * @return array{team: Team, owner: User, admin: User, member: User}
 */
function organizationWithStaff(string $name = 'Acme Training'): array
{
    $team = Team::factory()->create(['name' => $name]);

    $people = [];

    foreach (['owner' => TeamRole::Owner, 'admin' => TeamRole::Admin, 'member' => TeamRole::Member] as $key => $role) {
        $people[$key] = organizationUser($team, $role);
    }

    return ['team' => $team, ...$people];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function organizationUser(Team $team, TeamRole $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);

    $team->members()->attach($user, ['role' => $role->value]);

    return $user;
}
