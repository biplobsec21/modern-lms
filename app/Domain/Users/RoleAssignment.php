<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Enums\OrganizationRole;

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
     * @return list<OrganizationRole>
     */
    public function assignableBy(OrganizationRole $actorRole): array
    {
        $roles = array_values(array_filter(
            OrganizationRole::cases(),
            fn (OrganizationRole $role): bool => $this->canAssign($actorRole, $role),
        ));

        usort($roles, fn (OrganizationRole $a, OrganizationRole $b): int => $b->level() <=> $a->level());

        return $roles;
    }

    public function canAssign(OrganizationRole $actorRole, OrganizationRole $role): bool
    {
        return $role !== OrganizationRole::Owner && $actorRole->isAtLeast($role);
    }

    /**
     * Whether the actor's role is high enough to manage a user holding the given role.
     */
    public function outranks(OrganizationRole $targetRole, OrganizationRole $actorRole): bool
    {
        return ! $actorRole->isAtLeast($targetRole);
    }

    /**
     * @throws RoleNotAssignable
     */
    public function assertCanAssign(OrganizationRole $actorRole, OrganizationRole $role): void
    {
        if ($role === OrganizationRole::Owner) {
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
        OrganizationRole $actorRole,
        int $targetId,
        OrganizationRole $currentRole,
        OrganizationRole $newRole,
    ): void {
        if ($actorId === $targetId) {
            throw CannotChangeRole::ownRole();
        }

        if ($currentRole === OrganizationRole::Owner) {
            throw CannotChangeRole::ownerOfOrganization();
        }

        if ($this->outranks($currentRole, $actorRole)) {
            throw CannotChangeRole::userOutranksYou();
        }

        $this->assertCanAssign($actorRole, $newRole);
    }
}
