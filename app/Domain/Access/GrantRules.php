<?php

declare(strict_types=1);

namespace App\Domain\Access;

use App\Enums\Permission;

/**
 * Who may hand out which permissions (ROL-03, ROL-06, ROL-13).
 *
 * Works on plain values (permission lists, ids, counts) so it can be tested
 * without a database; Actions gather the values and call these checks inside
 * their transaction. Whether the actor holds the permission to manage roles
 * at all is the policy's job.
 */
final class GrantRules
{
    /**
     * Granting a role: the actor must hold every permission the role carries,
     * and only an owner grants the owner role.
     *
     * @param  list<Permission>  $actorPermissions
     * @param  list<Permission>  $rolePermissions
     *
     * @throws AccessDenied
     */
    public function assertCanGrant(array $actorPermissions, array $rolePermissions, bool $roleIsOwner, bool $actorIsOwner): void
    {
        if ($roleIsOwner && ! $actorIsOwner) {
            throw AccessDenied::ownerRoleRestricted();
        }

        $this->assertHeld($actorPermissions, $rolePermissions);
    }

    /**
     * Revoking the owner role is for owners only; other roles need nothing
     * beyond the policy's permission.
     *
     * @throws AccessDenied
     */
    public function assertCanRevoke(bool $roleIsOwner, bool $actorIsOwner): void
    {
        if ($roleIsOwner && ! $actorIsOwner) {
            throw AccessDenied::ownerRoleRestricted();
        }
    }

    /**
     * Editing a custom role's permissions: anything added must be held by the
     * actor; permissions the role already had may stay.
     *
     * @param  list<Permission>  $actorPermissions
     * @param  list<Permission>  $current
     * @param  list<Permission>  $new
     *
     * @throws AccessDenied
     */
    public function assertCanEdit(array $actorPermissions, array $current, array $new): void
    {
        $this->assertHeld($actorPermissions, array_values(array_filter(
            $new,
            fn (Permission $permission) => ! in_array($permission, $current, true),
        )));
    }

    /**
     * Managing another person (password, mobile number, roles, removal): they
     * must hold no permission the actor lacks, so nobody acts on someone more
     * powerful than themselves.
     *
     * @param  list<Permission>  $actorPermissions
     * @param  list<Permission>  $targetPermissions
     *
     * @throws AccessDenied
     */
    public function assertCanManage(array $actorPermissions, array $targetPermissions): void
    {
        foreach ($targetPermissions as $permission) {
            if (! in_array($permission, $actorPermissions, true)) {
                throw AccessDenied::targetHoldsMore();
            }
        }
    }

    /**
     * @throws AccessDenied
     */
    public function assertCustom(bool $isSystem): void
    {
        if ($isSystem) {
            throw AccessDenied::systemRoleReadOnly();
        }
    }

    /**
     * @throws AccessDenied
     */
    public function assertNotSelf(int $actorId, int $targetId): void
    {
        if ($actorId === $targetId) {
            throw AccessDenied::actOnSelf();
        }
    }

    /**
     * @throws AccessDenied
     */
    public function assertNotHeld(int $holders): void
    {
        if ($holders > 0) {
            throw AccessDenied::roleStillHeld($holders);
        }
    }

    /**
     * Taking the owner role away from someone (or removing them): refused
     * when they are the only owner left.
     *
     * @param  int  $owners  current holders of the owner role, the target included
     *
     * @throws AccessDenied
     */
    public function assertOwnerRemains(int $owners): void
    {
        if ($owners <= 1) {
            throw AccessDenied::ownerRequired();
        }
    }

    /**
     * @param  list<Permission>  $actorPermissions
     * @param  list<Permission>  $wanted
     *
     * @throws AccessDenied
     */
    private function assertHeld(array $actorPermissions, array $wanted): void
    {
        foreach ($wanted as $permission) {
            if (! in_array($permission, $actorPermissions, true)) {
                throw AccessDenied::permissionNotHeld($permission->label());
            }
        }
    }
}
