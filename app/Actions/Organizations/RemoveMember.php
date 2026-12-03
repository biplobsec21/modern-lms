<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Domain\Users\CannotRemoveMember;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Domain\Users\RoleAssignment;
use App\Enums\AuditAction;
use App\Enums\OrganizationRole;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class RemoveMember
{
    public function __construct(
        private readonly RoleAssignment $roles,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Remove a person from the organization (AUD-01).
     *
     * The membership row is still deleted; 1.4 replaces this with suspension
     * (business rule 27) before any learning record exists. The person loses
     * access on their next request.
     *
     * The caller authorizes the actor; this action enforces the business rules.
     *
     * @throws NotAMemberOfOrganization
     * @throws CannotRemoveMember
     */
    public function handle(User $actor, Organization $organization, User $target): void
    {
        DB::transaction(function () use ($actor, $organization, $target): void {
            $memberships = Membership::query()
                ->where('organization_id', $organization->id)
                ->whereIn('user_id', [$actor->id, $target->id])
                ->lockForUpdate()
                ->get()
                ->keyBy('user_id');

            $actorMembership = $memberships->get($actor->id) ?? throw NotAMemberOfOrganization::actor();
            $membership = $memberships->get($target->id) ?? throw NotAMemberOfOrganization::user();

            if ($membership->role === OrganizationRole::Owner) {
                throw CannotRemoveMember::ownerOfOrganization();
            }

            if ($this->roles->outranks($membership->role, $actorMembership->role)) {
                throw CannotRemoveMember::userOutranksYou();
            }

            $membership->delete();

            $this->audit->record(
                $organization,
                AuditAction::MemberRemoved,
                AuditSubject::for($target),
                AuditChanges::between(['role' => $membership->role], ['role' => null]),
                actor: $actor,
            );
        });
    }
}
