<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Sections of the permission catalogue, used to group checklists and the
 * permission matrix (ROL-01).
 */
enum PermissionGroup: string
{
    case Organization = 'organization';
    case Membership = 'membership';
    case UserAdministration = 'user_administration';
    case Access = 'access';
    case Curriculum = 'curriculum';
    case Audit = 'audit';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Organization => 'Organization',
            self::Membership => 'Membership',
            self::UserAdministration => 'User administration',
            self::Access => 'Roles and access',
            self::Curriculum => 'Curriculum',
            self::Audit => 'Audit log',
        };
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return array_values(array_filter(Permission::cases(), fn (Permission $permission) => $permission->group() === $this));
    }
}
