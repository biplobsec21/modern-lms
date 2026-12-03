<?php

namespace App\Data;

use App\Enums\Permission;
use App\Enums\PermissionGroup;

/**
 * The permission catalogue as pages see it, grouped, with translated labels
 * and whether the signed-in person holds each permission (ROL-01, ROL-06).
 */
final class PermissionCatalogue
{
    /**
     * @param  list<Permission>  $held
     * @return list<array{key: string, label: string, permissions: list<array{key: string, label: string, separate: bool, held: bool}>}>
     */
    public static function for(array $held): array
    {
        return array_map(fn (PermissionGroup $group) => [
            'key' => $group->value,
            'label' => __($group->label()),
            'permissions' => array_map(fn (Permission $permission) => [
                'key' => $permission->value,
                'label' => __($permission->label()),
                'separate' => $permission->isSeparate(),
                'held' => in_array($permission, $held, true),
            ], $group->permissions()),
        ], PermissionGroup::cases());
    }
}
