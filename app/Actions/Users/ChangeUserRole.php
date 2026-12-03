<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Users\CannotChangeRole;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Domain\Users\RoleAssignment;
use App\Domain\Users\RoleNotAssignable;
use App\Enums\AuditAction;
use App\Enums\OrganizationRole;
use App\Events\Users\UserRoleChanged;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class ChangeUserRole
{
    public function __construct(
        private readonly RoleAssignment $roles,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Change the role a user holds in the organization.
     *
     * The caller authorizes the actor; this action enforces the business rules.
     *
     * @throws NotAMemberOfOrganization
     * @throws CannotChangeRole
     * @throws RoleNotAssignable
     */
    public function handle(User $actor, Organization $organization, User $target, OrganizationRole $role): Membership
    {
        return DB::transaction(function () use ($actor, $organization, $target, $role): Membership {
            $memberships = Membership::query()
                ->where('organization_id', $organization->id)
                ->whereIn('user_id', [$actor->id, $target->id])
                ->lockForUpdate()
                ->get()
                ->keyBy('user_id');

            $actorMembership = $memberships->get($actor->id) ?? throw NotAMemberOfOrganization::actor();
            $membership = $memberships->get($target->id) ?? throw NotAMemberOfOrganization::user();

            $this->roles->assertCanChange(
                $actor->id,
                $actorMembership->role,
                $target->id,
                $membership->role,
                $role,
            );

            if ($membership->role === $role) {
                return $membership;
            }

            $previousRole = $membership->role;

            $membership->update(['role' => $role]);

            $this->audit->record(
                $organization,
                AuditAction::MemberRoleChanged,
                AuditSubject::for($target),
                AuditChanges::between(['role' => $previousRole], ['role' => $role]),
                actor: $actor,
            );

            UserRoleChanged::dispatch($organization->id, $target->id, $actor->id, $previousRole->value, $role->value);

            return $membership;
        });
    }
}
