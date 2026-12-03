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
use App\Support\Access\RoleDefinitions;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class CreateRole
{
    public function __construct(
        private readonly Access $access,
        private readonly GrantRules $rules,
        private readonly RoleDefinitions $definitions,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Create a custom role of the organization from catalogue permissions
     * (ROL-03). Every permission must be one the actor holds (ROL-06).
     *
     * @param  list<Permission>  $permissions
     *
     * @throws AccessDenied
     * @throws RoleNameTaken
     */
    public function handle(User $actor, Organization $organization, string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($actor, $organization, $name, $permissions): Role {
            $name = trim($name);
            $permissions = RoleDefinitions::normalize($permissions);

            $this->rules->assertCanEdit($this->access->permissionsIn($actor, $organization), [], $permissions);
            $this->definitions->assertNameFree($organization, $name);

            $role = $this->definitions->create($organization, $name, $permissions);

            $this->audit->record(
                $organization,
                AuditAction::RoleCreated,
                AuditSubject::for($role),
                AuditChanges::between([], ['name' => $role->name, 'permissions' => RoleDefinitions::keys($permissions)]),
                actor: $actor,
            );

            return $role;
        });
    }
}
