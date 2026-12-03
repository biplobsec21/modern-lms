<?php

namespace App\Policies;

use App\Enums\TeamPermission;
use App\Models\Team;
use App\Models\User;

/**
 * User administration inside one organization (team).
 *
 * Every ability is checked against a specific team: the actor must hold the
 * permission in that team and, where a user is targeted, that user must be a
 * member of the same team. Business conditions (role hierarchy, first sign-in)
 * are enforced by the domain rules in App\Domain\Users.
 */
class UserPolicy
{
    /**
     * Determine whether the actor can list the users of the team.
     */
    public function viewAny(User $actor, Team $team): bool
    {
        return $actor->hasTeamPermission($team, TeamPermission::ViewUsers);
    }

    /**
     * Determine whether the actor can open a user of the team.
     */
    public function view(User $actor, User $target, Team $team): bool
    {
        return $this->allows($actor, $target, $team, TeamPermission::ViewUsers);
    }

    /**
     * Determine whether the actor can create users in the team.
     */
    public function create(User $actor, Team $team): bool
    {
        return $actor->hasTeamPermission($team, TeamPermission::CreateUser);
    }

    /**
     * Determine whether the actor can change the user's role in the team.
     */
    public function updateRole(User $actor, User $target, Team $team): bool
    {
        return $this->allows($actor, $target, $team, TeamPermission::UpdateUserRole);
    }

    /**
     * Determine whether the actor can set a temporary password for the user.
     */
    public function resetPassword(User $actor, User $target, Team $team): bool
    {
        return $this->allows($actor, $target, $team, TeamPermission::ResetUserPassword);
    }

    /**
     * Determine whether the actor can correct the user's mobile number.
     */
    public function updateMobile(User $actor, User $target, Team $team): bool
    {
        return $this->allows($actor, $target, $team, TeamPermission::UpdateUserMobile);
    }

    private function allows(User $actor, User $target, Team $team, TeamPermission $permission): bool
    {
        return $actor->hasTeamPermission($team, $permission) && $target->belongsToTeam($team);
    }
}
