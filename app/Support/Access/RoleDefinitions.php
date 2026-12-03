<?php

declare(strict_types=1);

namespace App\Support\Access;

use App\Domain\Access\RoleNameTaken;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\Role;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Writes custom roles of one organization through the permission package
 * (ROL-03). Actions decide whether a change is allowed; this class only
 * stores it and clears the package's cache.
 */
final class RoleDefinitions
{
    public function __construct(
        private readonly PermissionRegistrar $registrar,
        private readonly Access $access,
    ) {}

    /**
     * @throws RoleNameTaken
     */
    public function assertNameFree(Organization $organization, string $name): void
    {
        if (SystemRole::isSystemName($name)) {
            throw RoleNameTaken::bySystemRole();
        }

        $taken = Role::query()
            ->where('organization_id', $organization->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($taken) {
            throw RoleNameTaken::inOrganization();
        }
    }

    /**
     * @param  list<Permission>  $permissions
     */
    public function create(Organization $organization, string $name, array $permissions): Role
    {
        $role = new Role;
        $role->forceFill([
            'name' => $name,
            'guard_name' => SyncPermissions::GUARD,
            'organization_id' => $organization->id,
        ])->save();

        $this->syncPermissions($role, $permissions);

        return $role;
    }

    /**
     * @param  list<Permission>  $permissions
     */
    public function update(Role $role, string $name, array $permissions): void
    {
        $role->forceFill(['name' => $name])->save();

        $this->syncPermissions($role, $permissions);
    }

    public function delete(Role $role): void
    {
        $role->delete();

        $this->forget();
    }

    /**
     * Unique and in catalogue order, so stored and audited lists compare equal.
     *
     * @param  list<Permission>  $permissions
     * @return list<Permission>
     */
    public static function normalize(array $permissions): array
    {
        return array_values(array_filter(Permission::cases(), fn (Permission $permission) => in_array($permission, $permissions, true)));
    }

    /**
     * @param  list<Permission>  $permissions
     * @return list<string>
     */
    public static function keys(array $permissions): array
    {
        $keys = array_map(fn (Permission $permission) => $permission->value, $permissions);
        sort($keys);

        return $keys;
    }

    /**
     * @param  list<Permission>  $permissions
     */
    private function syncPermissions(Role $role, array $permissions): void
    {
        $ids = PermissionModel::query()
            ->where('guard_name', SyncPermissions::GUARD)
            ->whereIn('name', self::keys($permissions))
            ->pluck('id')
            ->all();

        $role->permissions()->sync($ids);
        $role->unsetRelation('permissions');

        $this->forget();
    }

    private function forget(): void
    {
        $this->registrar->forgetCachedPermissions();
        $this->access->flush();
    }
}
