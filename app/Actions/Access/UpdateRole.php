<?php

declare(strict_types=1);

namespace App\Actions\Access;

use App\Domain\Access\AccessDenied;
use App\Domain\Access\GrantRules;
use App\Domain\Access\RoleNameTaken;
use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Access\Guard;
use App\Support\Access\MemberRoles;
use App\Support\Access\RoleDefinitions;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class UpdateRole
{
    public function __construct(
        private readonly Access $access,
        private readonly Guard $guard,
        private readonly GrantRules $rules,
        private readonly RoleDefinitions $definitions,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Rename a custom role or change its permissions (ROL-03). System roles
     * are read-only; permissions added must be held by the actor (ROL-06).
     * Holders get the new permissions on their next request.
     *
     * @param  list<Permission>  $permissions
     *
     * @throws AccessDenied
     * @throws RoleNameTaken
     */
    public function handle(User $actor, Organization $organization, Role $role, string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($actor, $organization, $role, $name, $permissions): Role {
            $this->guard->assertAvailable($organization, $role);
            $this->rules->assertCustom($role->isSystem());

            $role = Role::query()->whereKey($role->id)->lockForUpdate()->with('permissions')->firstOrFail();
            $name = trim($name);
            $permissions = RoleDefinitions::normalize($permissions);
            $current = MemberRoles::permissionsOf($role);

            $this->rules->assertCanEdit($this->access->permissionsIn($actor, $organization), $current, $permissions);

            if (mb_strtolower($name) !== mb_strtolower($role->name)) {
                $this->definitions->assertNameFree($organization, $name);
            }

            $before = ['name' => $role->name, 'permissions' => RoleDefinitions::keys($current)];

            $this->definitions->update($role, $name, $permissions);

            $changes = AuditChanges::between($before, ['name' => $role->name, 'permissions' => RoleDefinitions::keys($permissions)]);

            if ($changes !== []) {
                $this->audit->record($organization, AuditAction::RoleUpdated, AuditSubject::for($role), $changes, actor: $actor);
            }

            return $role;
        });
    }
}
