<?php

namespace App\Data;

use App\Enums\Permission;
use App\Models\Role;
use App\Support\Access\MemberRoles;

/**
 * A role as pages see it: public id, display name, whether it is a system
 * template, and its permission keys. Template names are translated; custom
 * names are shown as entered.
 */
readonly class RoleOption
{
    /**
     * @param  list<string>  $permissions
     */
    public function __construct(
        public string $id,
        public string $name,
        public bool $system,
        public array $permissions,
    ) {}

    public static function from(Role $role, bool $withPermissions = true): self
    {
        return new self(
            id: $role->public_id,
            name: $role->isSystem() ? __($role->label()) : $role->name,
            system: $role->isSystem(),
            permissions: $withPermissions ? array_map(fn (Permission $permission) => $permission->value, MemberRoles::permissionsOf($role)) : [],
        );
    }

    /**
     * @param  iterable<Role>  $roles
     * @return list<self>
     */
    public static function list(iterable $roles, bool $withPermissions = true): array
    {
        $options = [];

        foreach ($roles as $role) {
            $options[] = self::from($role, $withPermissions);
        }

        return $options;
    }
}
