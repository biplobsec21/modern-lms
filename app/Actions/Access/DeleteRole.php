<?php

declare(strict_types=1);

namespace App\Actions\Access;

use App\Domain\Access\AccessDenied;
use App\Domain\Access\GrantRules;
use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\Guard;
use App\Support\Access\MemberRoles;
use App\Support\Access\RoleDefinitions;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class DeleteRole
{
    public function __construct(
        private readonly Guard $guard,
        private readonly GrantRules $rules,
        private readonly MemberRoles $roles,
        private readonly RoleDefinitions $definitions,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Delete a custom role nobody holds (ROL-03). System roles cannot be
     * deleted, and a held role must first be revoked from its holders and
     * any pending invitation offering it cancelled.
     *
     * @throws AccessDenied
     */
    public function handle(User $actor, Organization $organization, Role $role): void
    {
        DB::transaction(function () use ($actor, $organization, $role): void {
            $this->guard->assertAvailable($organization, $role);
            $this->rules->assertCustom($role->isSystem());

            $role = Role::query()->whereKey($role->id)->lockForUpdate()->with('permissions')->firstOrFail();

            $this->rules->assertNotHeld($this->roles->holders($organization, $role));

            if (($invitations = $this->roles->pendingInvitations($organization, $role)) > 0) {
                throw AccessDenied::roleInvited($invitations);
            }

            $before = ['name' => $role->name, 'permissions' => RoleDefinitions::keys(MemberRoles::permissionsOf($role))];
            $subject = AuditSubject::for($role);

            $this->definitions->delete($role);

            $this->audit->record($organization, AuditAction::RoleDeleted, $subject, AuditChanges::between($before, []), actor: $actor);
        });
    }
}
