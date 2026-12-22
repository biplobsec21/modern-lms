<?php

declare(strict_types=1);

namespace App\Support\Access;

use App\Enums\MembershipStatus;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Reads and writes role assignments of one organization (ROL-04, ROL-09).
 *
 * Wraps the permission package so the rest of the app never has to remember
 * to select the organization first: every call runs inside
 * CurrentOrganization::runAs(), and roles are always looked up among the
 * templates and that organization's own custom roles.
 */
final class MemberRoles
{
    public function __construct(
        private readonly CurrentOrganization $current,
        private readonly Access $access,
    ) {}

    /**
     * A template or one of the organization's custom roles, by public id.
     */
    public function find(Organization $organization, string $publicId): ?Role
    {
        return Role::query()->availableIn($organization)->where('public_id', $publicId)->first();
    }

    public function template(SystemRole $role): Role
    {
        return Role::query()->system()->where('name', $role->value)->sole();
    }

    /**
     * Templates first (in SystemRole order), then custom roles by name.
     *
     * @return list<Role>
     */
    public function available(Organization $organization): array
    {
        $order = array_flip(array_map(fn (SystemRole $role) => $role->value, SystemRole::cases()));

        /** @var list<Role> $roles */
        $roles = Role::query()->availableIn($organization)->with('permissions')->get()->all();

        usort($roles, fn (Role $a, Role $b) => self::sortKey($a, $order) <=> self::sortKey($b, $order));

        return $roles;
    }

    /**
     * @param  array<string, int>  $order
     */
    private static function sortKey(Role $role, array $order): string
    {
        return $role->isSystem()
            ? sprintf('0-%03d', $order[$role->name] ?? 999)
            : '1-'.mb_strtolower($role->name);
    }

    /**
     * The roles the actor may grant: every permission held by the actor, and
     * the owner role only for owners (ROL-06).
     *
     * @return list<Role>
     */
    public function grantableBy(User $actor, Organization $organization): array
    {
        $held = $this->access->permissionsIn($actor, $organization);
        $isOwner = $this->access->isOwner($actor, $organization);

        return array_values(array_filter(
            $this->available($organization),
            fn (Role $role) => ($role->systemRole() !== SystemRole::Owner || $isOwner)
                && array_all(self::permissionsOf($role), fn (Permission $permission) => in_array($permission, $held, true)),
        ));
    }

    /**
     * Roles held in the organization, keyed by user id.
     *
     * @param  list<int>  $userIds
     * @return array<int, list<Role>>
     */
    public function of(Organization $organization, array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $rows = DB::table('model_has_roles')
            ->where('organization_id', $organization->id)
            ->where('model_type', (new User)->getMorphClass())
            ->whereIn('model_id', $userIds)
            ->orderBy('role_id')
            ->get(['model_id', 'role_id']);

        $roles = Role::query()->availableIn($organization)->whereIn('id', $rows->pluck('role_id')->unique()->all())->get()->keyBy('id');

        $byUser = [];

        foreach ($rows as $row) {
            if ($role = $roles->get($row->role_id)) {
                $byUser[(int) $row->model_id][] = $role;
            }
        }

        return $byUser;
    }

    /**
     * @return list<Role>
     */
    public function ofUser(Organization $organization, User $user): array
    {
        return $this->of($organization, [$user->id])[$user->id] ?? [];
    }

    public function holders(Organization $organization, Role $role): int
    {
        return DB::table('model_has_roles')
            ->where('organization_id', $organization->id)
            ->where('role_id', $role->id)
            ->count();
    }

    /**
     * Pending invitations that would grant the role when accepted.
     */
    public function pendingInvitations(Organization $organization, Role $role): int
    {
        return $this->current->runAs($organization, fn (): int => $organization->invitations()
            ->where('role_id', $role->id)
            ->whereNull('accepted_at')
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count());
    }

    /**
     * Number of owners with an active membership, locking their assignment
     * and membership rows for the rest of the transaction so two owners
     * cannot remove or suspend each other at the same time. A suspended
     * owner does not count (business rule 2).
     */
    public function lockOwners(Organization $organization): int
    {
        return DB::table('model_has_roles')
            ->join('organization_memberships', function (JoinClause $join): void {
                $join->on('organization_memberships.user_id', '=', 'model_has_roles.model_id')
                    ->on('organization_memberships.organization_id', '=', 'model_has_roles.organization_id');
            })
            ->where('model_has_roles.organization_id', $organization->id)
            ->where('model_has_roles.model_type', (new User)->getMorphClass())
            ->where('model_has_roles.role_id', $this->template(SystemRole::Owner)->id)
            ->where('organization_memberships.status', MembershipStatus::Active->value)
            ->lockForUpdate()
            ->count();
    }

    /**
     * People who hold the owner role with an active membership: those who
     * decide on support access (PRV-16).
     *
     * @return Collection<int, User>
     */
    public function activeOwners(Organization $organization): Collection
    {
        $ids = DB::table('model_has_roles')
            ->join('organization_memberships', function (JoinClause $join): void {
                $join->on('organization_memberships.user_id', '=', 'model_has_roles.model_id')
                    ->on('organization_memberships.organization_id', '=', 'model_has_roles.organization_id');
            })
            ->where('model_has_roles.organization_id', $organization->id)
            ->where('model_has_roles.model_type', (new User)->getMorphClass())
            ->where('model_has_roles.role_id', $this->template(SystemRole::Owner)->id)
            ->where('organization_memberships.status', MembershipStatus::Active->value)
            ->pluck('model_has_roles.model_id');

        return User::query()->whereIn('id', $ids)->orderBy('name')->get();
    }

    /**
     * Active members who hold at least one of the given permissions through
     * any role, template or custom, ordered by name. Used to decide who may
     * be named for a responsibility (a course owner, an instructor) and to
     * fill the pickers for it.
     *
     * @return Collection<int, User>
     */
    public function activeMembersHolding(Organization $organization, Permission ...$permissions): Collection
    {
        $ids = DB::table('model_has_roles')
            ->join('organization_memberships', function (JoinClause $join): void {
                $join->on('organization_memberships.user_id', '=', 'model_has_roles.model_id')
                    ->on('organization_memberships.organization_id', '=', 'model_has_roles.organization_id');
            })
            ->join('role_has_permissions', 'role_has_permissions.role_id', '=', 'model_has_roles.role_id')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('model_has_roles.organization_id', $organization->id)
            ->where('model_has_roles.model_type', (new User)->getMorphClass())
            ->where('organization_memberships.status', MembershipStatus::Active->value)
            ->whereIn('permissions.name', array_map(fn (Permission $permission): string => $permission->value, $permissions))
            ->distinct()
            ->pluck('model_has_roles.model_id');

        return User::query()->whereIn('id', $ids)->orderBy('name')->orderBy('id')->get();
    }

    /**
     * Whether the person holds the owner role, whatever their membership
     * status.
     */
    public function holdsOwnerRole(Organization $organization, User $user): bool
    {
        return DB::table('model_has_roles')
            ->where('organization_id', $organization->id)
            ->where('model_type', (new User)->getMorphClass())
            ->where('model_id', $user->id)
            ->where('role_id', $this->template(SystemRole::Owner)->id)
            ->exists();
    }

    /**
     * Permissions of the roles the person holds, whatever their membership
     * status. Used to compare people when suspending or reinstating, where
     * a suspended member would otherwise look permission-less.
     *
     * @return list<Permission>
     */
    public function heldPermissions(Organization $organization, User $user): array
    {
        $held = [];

        foreach ($this->ofUser($organization, $user) as $role) {
            array_push($held, ...self::permissionsOf($role));
        }

        return array_values(array_filter(Permission::cases(), fn (Permission $permission) => in_array($permission, $held, true)));
    }

    public function grant(Organization $organization, User $user, Role $role): void
    {
        $this->current->runAs($organization, function () use ($user, $role): void {
            $user->unsetRelation('roles')->assignRole($role);
        });

        $this->access->flush();
    }

    public function revoke(Organization $organization, User $user, Role $role): void
    {
        $this->current->runAs($organization, function () use ($user, $role): void {
            $user->unsetRelation('roles')->removeRole($role);
        });

        $this->access->flush();
    }

    /**
     * Remove every role the user holds in the organization (on leaving it).
     *
     * @return list<Role> the roles removed
     */
    public function revokeAll(Organization $organization, User $user): array
    {
        $roles = $this->ofUser($organization, $user);

        foreach ($roles as $role) {
            $this->revoke($organization, $user, $role);
        }

        return $roles;
    }

    /**
     * @return list<Permission>
     */
    public static function permissionsOf(Role $role): array
    {
        $names = $role->permissions->pluck('name')->all();

        return array_values(array_filter(Permission::cases(), fn (Permission $permission) => in_array($permission->value, $names, true)));
    }

    /**
     * Users of the organization holding the role.
     *
     * @return Builder<User>
     */
    public function holdersQuery(Organization $organization, Role $role): Builder
    {
        return User::query()->whereIn('id', DB::table('model_has_roles')
            ->where('organization_id', $organization->id)
            ->where('role_id', $role->id)
            ->where('model_type', (new User)->getMorphClass())
            ->select('model_id'));
    }
}
