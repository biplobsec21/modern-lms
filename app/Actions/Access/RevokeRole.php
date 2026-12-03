<?php

declare(strict_types=1);

namespace App\Actions\Access;

use App\Domain\Access\AccessDenied;
use App\Domain\Access\GrantRules;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\Guard;
use App\Support\Access\MemberRoles;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class RevokeRole
{
    public function __construct(
        private readonly Guard $guard,
        private readonly GrantRules $rules,
        private readonly MemberRoles $roles,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Take one role away from a member (ROL-09).
     *
     * The caller authorizes the actor; this action enforces the business
     * rules: not on yourself, not on someone holding a permission you lack,
     * the owner role only by an owner, and never the last owner (ROL-06,
     * ROL-13). The member loses its permissions on their next request.
     *
     * @throws AccessDenied
     * @throws NotAMemberOfOrganization
     */
    public function handle(User $actor, Organization $organization, User $member, Role $role): void
    {
        DB::transaction(function () use ($actor, $organization, $member, $role): void {
            $this->guard->assertAvailable($organization, $role);

            if (! in_array($role->id, array_map(fn (Role $held) => $held->id, $this->roles->ofUser($organization, $member)), true)) {
                throw AccessDenied::notHeld();
            }

            $owners = Guard::isOwnerRole($role) ? $this->roles->lockOwners($organization) : null;

            // The only owner revoking their own owner role hears why before the self rule.
            if ($owners !== null && $actor->is($member)) {
                $this->rules->assertOwnerRemains($owners);
            }

            $this->guard->assertCanManage($actor, $organization, $member);
            $this->guard->assertCanRevoke($actor, $organization, $role);

            if ($owners !== null) {
                $this->rules->assertOwnerRemains($owners);
            }

            $this->roles->revoke($organization, $member, $role);

            $this->audit->record(
                $organization,
                AuditAction::MemberRoleRevoked,
                AuditSubject::for($member),
                AuditChanges::between(['role' => $role->name], []),
                metadata: ['role' => $role->public_id],
                actor: $actor,
            );
        });
    }
}
