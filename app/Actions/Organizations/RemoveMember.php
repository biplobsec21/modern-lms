<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Domain\Access\AccessDenied;
use App\Domain\Access\GrantRules;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\AuditAction;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Access\Guard;
use App\Support\Access\MemberRoles;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class RemoveMember
{
    public function __construct(
        private readonly Guard $guard,
        private readonly GrantRules $rules,
        private readonly Access $access,
        private readonly MemberRoles $roles,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Remove a person from the organization (AUD-01).
     *
     * The membership row is still deleted; 1.4 replaces this with suspension
     * (business rule 27) before any learning record exists. The person loses
     * access on their next request, and every role they held there.
     *
     * The caller authorizes the actor; this action enforces the business
     * rules: never yourself, never someone holding a permission you lack, and
     * never the last owner (ROL-06, ROL-13).
     *
     * @throws NotAMemberOfOrganization
     * @throws AccessDenied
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

            if (! $memberships->has($actor->id)) {
                throw NotAMemberOfOrganization::actor();
            }

            $membership = $memberships->get($target->id) ?? throw NotAMemberOfOrganization::user();

            $owners = $this->access->isOwner($target, $organization) ? $this->roles->lockOwners($organization) : null;

            // The only owner removing themselves hears why before the self rule.
            if ($owners !== null && $actor->is($target)) {
                $this->rules->assertOwnerRemains($owners);
            }

            $this->guard->assertCanManageMembership($actor, $organization, $target);

            if ($owners !== null) {
                $this->rules->assertOwnerRemains($owners);
            }

            $removed = $this->roles->revokeAll($organization, $target);

            $membership->delete();

            $this->audit->record(
                $organization,
                AuditAction::MemberRemoved,
                AuditSubject::for($target),
                AuditChanges::between(['roles' => array_map(fn (Role $role) => $role->name, $removed)], ['roles' => []]),
                actor: $actor,
            );
        });
    }
}
