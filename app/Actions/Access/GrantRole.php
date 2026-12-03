<?php

declare(strict_types=1);

namespace App\Actions\Access;

use App\Domain\Access\AccessDenied;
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

class GrantRole
{
    public function __construct(
        private readonly Guard $guard,
        private readonly MemberRoles $roles,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Give a member one more of the organization's roles (ROL-09).
     *
     * The caller authorizes the actor; this action enforces the business
     * rules: not on yourself, not on someone holding a permission you lack,
     * and only roles whose permissions you hold (ROL-06). Takes effect on the
     * member's next request.
     *
     * @throws AccessDenied
     * @throws NotAMemberOfOrganization
     */
    public function handle(User $actor, Organization $organization, User $member, Role $role): void
    {
        DB::transaction(function () use ($actor, $organization, $member, $role): void {
            $this->guard->assertCanManage($actor, $organization, $member);
            $this->guard->assertCanGrant($actor, $organization, $role);

            if (in_array($role->id, array_map(fn (Role $held) => $held->id, $this->roles->ofUser($organization, $member)), true)) {
                throw AccessDenied::alreadyHeld();
            }

            $this->roles->grant($organization, $member, $role);

            $this->audit->record(
                $organization,
                AuditAction::MemberRoleGranted,
                AuditSubject::for($member),
                AuditChanges::between([], ['role' => $role->name]),
                metadata: ['role' => $role->public_id],
                actor: $actor,
            );
        });
    }
}
