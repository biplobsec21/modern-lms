<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Enums\TeamRole;

/**
 * Business rules for who may give which role to whom inside an organization.
 *
 * An actor may hand out only roles that are not above their own, the owner
 * role is never handed out through user administration, nobody changes their
 * own role, and the organization's owner keeps the owner role.
 */
class RoleAssignment
{
    /**
     * The roles an actor holding the given role may assign, highest first.
     *
     * @return list<TeamRole>
     */
    public function assignableBy(TeamRole $actorRole): array
    {
        $roles = array_values(array_filter(
            TeamRole::cases(),
            fn (TeamRole $role): bool => $this->canAssign($actorRole, $role),
        ));

        usort($roles, fn (TeamRole $a, TeamRole $b): int => $b->level() <=> $a->level());

        return $roles;
    }

    public function canAssign(TeamRole $actorRole, TeamRole $role): bool
    {
        return $role !== TeamRole::Owner && $actorRole->isAtLeast($role);
    }

    /**
     * Whether the actor's role is high enough to manage a user holding the given role.
     */
    public function outranks(TeamRole $targetRole, TeamRole $actorRole): bool
    {
        return ! $actorRole->isAtLeast($targetRole);
    }

    /**
     * @throws RoleNotAssignable
     */
    public function assertCanAssign(TeamRole $actorRole, TeamRole $role): void
    {
        if ($role === TeamRole::Owner) {
            throw RoleNotAssignable::ownerRole();
        }

        if (! $actorRole->isAtLeast($role)) {
            throw RoleNotAssignable::aboveYourOwn();
        }
    }

    /**
     * @throws CannotChangeRole
     * @throws RoleNotAssignable
     */
    public function assertCanChange(
        int $actorId,
        TeamRole $actorRole,
        int $targetId,
        TeamRole $currentRole,
        TeamRole $newRole,
    ): void {
        if ($actorId === $targetId) {
            throw CannotChangeRole::ownRole();
        }

        if ($currentRole === TeamRole::Owner) {
            throw CannotChangeRole::ownerOfOrganization();
        }

        if ($this->outranks($currentRole, $actorRole)) {
            throw CannotChangeRole::userOutranksYou();
        }

        $this->assertCanAssign($actorRole, $newRole);
    }
}
