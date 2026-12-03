<?php

declare(strict_types=1);

namespace App\Support\Access;

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use UnexpectedValueException;

/**
 * The one place that answers "may this person do this in this organization"
 * (ROL-08, ROL-09).
 *
 * Checks, in order: an active membership in the organization (which the
 * permission package knows nothing about), then the permission through the
 * roles the person holds there. Policies and page data ask this service;
 * nothing else calls the package's checks.
 *
 * Bound as a scoped singleton, so each request or job starts from the
 * database. Actions that change roles call flush(), so a change made earlier
 * in the same process is seen too.
 */
final class Access
{
    /** @var array<string, list<Permission>> keyed by "user:organization" */
    private array $permissions = [];

    public function __construct(
        private readonly CurrentOrganization $current,
        private readonly SupportVisit $supportVisit,
    ) {}

    public function allows(User $user, Permission $permission, Organization $organization): bool
    {
        return in_array($permission, $this->permissionsIn($user, $organization), true);
    }

    /**
     * For checks named by a string, such as a permission key sent by code
     * outside the catalogue's enum. An unknown key is a programming error:
     * it is reported and denied.
     */
    public function allowsKey(User $user, string $key, Organization $organization): bool
    {
        $permission = Permission::tryFrom($key);

        if ($permission === null) {
            report(new UnexpectedValueException("Unknown permission [{$key}]."));

            return false;
        }

        return $this->allows($user, $permission, $organization);
    }

    /**
     * Every catalogue permission the person holds in the organization; none
     * without an active membership.
     *
     * @return list<Permission>
     */
    public function permissionsIn(User $user, Organization $organization): array
    {
        return $this->permissions["{$user->id}:{$organization->id}"] ??= $this->load($user, $organization);
    }

    /**
     * Whether the person holds the given system or custom role in the organization.
     */
    public function hasRole(User $user, string $roleName, Organization $organization): bool
    {
        if ($user->activeMembershipIn($organization) === null) {
            return false;
        }

        return $this->current->runAs($organization, function () use ($user, $roleName): bool {
            $user->unsetRelation('roles');

            return $user->hasRole($roleName);
        });
    }

    public function isOwner(User $user, Organization $organization): bool
    {
        return $this->hasRole($user, SystemRole::Owner->value, $organization);
    }

    /**
     * Forget what was loaded, after roles or role permissions changed.
     */
    public function flush(): void
    {
        $this->permissions = [];
    }

    /**
     * @return list<Permission>
     */
    private function load(User $user, Organization $organization): array
    {
        if ($user->activeMembershipIn($organization) === null) {
            // Platform staff looking in under an active support grant get the
            // fixed read-only set; membership, when there is one, always wins
            // (ROL-12, PRV-16).
            $grant = $this->supportVisit->grantFor($organization);

            return $grant !== null && $grant->requested_by === $user->id
                ? Permission::supportViewSet()
                : [];
        }

        return $this->current->runAs($organization, function () use ($user): array {
            // The package memoises the roles relation on the model for whichever
            // organization was current when it was first read.
            $user->unsetRelation('roles')->unsetRelation('permissions');

            $names = $user->getAllPermissions()->pluck('name')->all();

            return array_values(array_filter(
                Permission::cases(),
                fn (Permission $permission) => in_array($permission->value, $names, true),
            ));
        });
    }
}
