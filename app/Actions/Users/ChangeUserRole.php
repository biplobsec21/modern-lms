<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Users\CannotChangeRole;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Domain\Users\RoleAssignment;
use App\Domain\Users\RoleNotAssignable;
use App\Enums\TeamRole;
use App\Events\Users\UserRoleChanged;
use App\Models\Membership;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChangeUserRole
{
    public function __construct(private readonly RoleAssignment $roles) {}

    /**
     * Change the role a user holds in the organization.
     *
     * The caller authorizes the actor; this action enforces the business rules.
     *
     * @throws NotAMemberOfOrganization
     * @throws CannotChangeRole
     * @throws RoleNotAssignable
     */
    public function handle(User $actor, Team $team, User $target, TeamRole $role): Membership
    {
        return DB::transaction(function () use ($actor, $team, $target, $role): Membership {
            $memberships = Membership::query()
                ->where('team_id', $team->id)
                ->whereIn('user_id', [$actor->id, $target->id])
                ->lockForUpdate()
                ->get()
                ->keyBy('user_id');

            $actorMembership = $memberships->get($actor->id) ?? throw NotAMemberOfOrganization::actor();
            $membership = $memberships->get($target->id) ?? throw NotAMemberOfOrganization::user();

            $this->roles->assertCanChange(
                $actor->id,
                $actorMembership->role,
                $target->id,
                $membership->role,
                $role,
            );

            if ($membership->role === $role) {
                return $membership;
            }

            $previousRole = $membership->role;

            $membership->update(['role' => $role]);

            UserRoleChanged::dispatch($team->id, $target->id, $actor->id, $previousRole->value, $role->value);

            return $membership;
        });
    }
}
