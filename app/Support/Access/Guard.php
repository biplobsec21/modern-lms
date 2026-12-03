<?php

declare(strict_types=1);

namespace App\Support\Access;

use App\Domain\Access\AccessDenied;
use App\Domain\Access\GrantRules;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\SystemRole;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;

/**
 * Gathers what the grant rules need (permissions held, owner status, the
 * role's organization) and applies App\Domain\Access\GrantRules. Actions
 * call it inside their transaction, after the policy allowed the request
 * (ROL-06, ROL-13).
 */
final class Guard
{
    public function __construct(
        private readonly Access $access,
        private readonly GrantRules $rules,
        private readonly MemberRoles $roles,
    ) {}

    /**
     * @throws AccessDenied
     */
    public function assertCanGrant(User $actor, Organization $organization, Role $role): void
    {
        $this->assertAvailable($organization, $role);

        $this->rules->assertCanGrant(
            $this->access->permissionsIn($actor, $organization),
            MemberRoles::permissionsOf($role),
            roleIsOwner: self::isOwnerRole($role),
            actorIsOwner: $this->access->isOwner($actor, $organization),
        );
    }

    /**
     * @throws AccessDenied
     */
    public function assertCanRevoke(User $actor, Organization $organization, Role $role): void
    {
        $this->assertAvailable($organization, $role);

        $this->rules->assertCanRevoke(self::isOwnerRole($role), $this->access->isOwner($actor, $organization));
    }

    /**
     * Acting on another member: never yourself, and never someone holding a
     * permission you lack.
     *
     * @throws AccessDenied
     * @throws NotAMemberOfOrganization
     */
    public function assertCanManage(User $actor, Organization $organization, User $target): void
    {
        $this->rules->assertNotSelf($actor->id, $target->id);

        if ($target->activeMembershipIn($organization) === null) {
            throw NotAMemberOfOrganization::user();
        }

        $this->rules->assertCanManage(
            $this->access->permissionsIn($actor, $organization),
            $this->access->permissionsIn($target, $organization),
        );
    }

    /**
     * Whether the actor may change the target's membership itself, active or
     * suspended (ACC-07): not yourself, and not someone whose held roles
     * carry a permission you lack. Held roles are read whatever the status,
     * so a suspended owner still outranks an administrator.
     *
     * @throws AccessDenied
     * @throws NotAMemberOfOrganization
     */
    public function assertCanManageMembership(User $actor, Organization $organization, User $target): void
    {
        $this->rules->assertNotSelf($actor->id, $target->id);

        $isMember = Membership::query()
            ->where('organization_id', $organization->id)
            ->where('user_id', $target->id)
            ->exists();

        if (! $isMember) {
            throw NotAMemberOfOrganization::user();
        }

        $this->rules->assertCanManage(
            $this->access->permissionsIn($actor, $organization),
            $this->roles->heldPermissions($organization, $target),
        );
    }

    /**
     * The same check as assertCanManageMembership(), as a yes or no.
     */
    public function canManageMembership(User $actor, Organization $organization, User $target): bool
    {
        try {
            $this->assertCanManageMembership($actor, $organization, $target);
        } catch (AccessDenied|NotAMemberOfOrganization) {
            return false;
        }

        return true;
    }

    /**
     * The same check as assertCanManage(), as a yes or no for page data.
     */
    public function canManage(User $actor, Organization $organization, User $target): bool
    {
        try {
            $this->assertCanManage($actor, $organization, $target);
        } catch (AccessDenied|NotAMemberOfOrganization) {
            return false;
        }

        return true;
    }

    /**
     * @throws AccessDenied
     */
    public function assertAvailable(Organization $organization, Role $role): void
    {
        if ($role->organization_id !== null && $role->organization_id !== $organization->id) {
            throw AccessDenied::roleNotAvailable();
        }
    }

    public static function isOwnerRole(Role $role): bool
    {
        return $role->systemRole() === SystemRole::Owner;
    }
}
