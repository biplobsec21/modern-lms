<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Domain\Access\AccessDenied;
use App\Domain\Access\GrantRules;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\AuditAction;
use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Access\Guard;
use App\Support\Access\MemberRoles;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class SuspendMember
{
    public function __construct(
        private readonly Guard $guard,
        private readonly GrantRules $rules,
        private readonly Access $access,
        private readonly MemberRoles $roles,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Suspend a person's membership (ACC-07, business rule 2).
     *
     * They are refused by the organization from their next request and keep
     * their role assignments and records. The caller authorizes the actor;
     * this action enforces the same limits as removal: never yourself, never
     * someone holding a permission you lack, and never the last active owner
     * (ROL-06, ROL-13). Suspending a suspended member changes nothing.
     *
     * @throws NotAMemberOfOrganization
     * @throws AccessDenied
     */
    public function handle(User $actor, Organization $organization, User $target, ?string $reason = null): void
    {
        DB::transaction(function () use ($actor, $organization, $target, $reason): void {
            $membership = MembershipLocks::lock($organization, $actor, $target);

            if ($membership->status === MembershipStatus::Suspended) {
                $this->guard->assertCanManageMembership($actor, $organization, $target);

                return;
            }

            $owners = $this->roles->holdsOwnerRole($organization, $target) ? $this->roles->lockOwners($organization) : null;

            // The only owner suspending themselves hears why before the self rule.
            if ($owners !== null && $actor->is($target)) {
                $this->rules->assertOwnerRemains($owners);
            }

            $this->guard->assertCanManageMembership($actor, $organization, $target);

            if ($owners !== null) {
                $this->rules->assertOwnerRemains($owners);
            }

            Membership::query()->whereKey($membership->id)->update(['status' => MembershipStatus::Suspended->value]);
            $this->access->flush();

            $reason = $reason === null ? null : (trim($reason) === '' ? null : trim($reason));

            $this->audit->record(
                $organization,
                AuditAction::MemberSuspended,
                AuditSubject::for($target),
                AuditChanges::between(['status' => MembershipStatus::Active->value], ['status' => MembershipStatus::Suspended->value]),
                metadata: $reason === null ? [] : ['reason' => $reason],
                actor: $actor,
            );
        });
    }
}
