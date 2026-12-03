<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Domain\Access\AccessDenied;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\AuditAction;
use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Access\Guard;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class ReinstateMember
{
    public function __construct(
        private readonly Guard $guard,
        private readonly Access $access,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Restore a suspended membership with the role assignments it kept
     * (ACC-07). The caller authorizes the actor; the actor may not reinstate
     * themselves or someone whose roles carry a permission they lack.
     * Reinstating an active member changes nothing.
     *
     * @throws NotAMemberOfOrganization
     * @throws AccessDenied
     */
    public function handle(User $actor, Organization $organization, User $target): void
    {
        DB::transaction(function () use ($actor, $organization, $target): void {
            $membership = MembershipLocks::lock($organization, $actor, $target);

            $this->guard->assertCanManageMembership($actor, $organization, $target);

            if ($membership->status === MembershipStatus::Active) {
                return;
            }

            Membership::query()->whereKey($membership->id)->update(['status' => MembershipStatus::Active->value]);
            $this->access->flush();

            $this->audit->record(
                $organization,
                AuditAction::MemberReinstated,
                AuditSubject::for($target),
                AuditChanges::between(['status' => MembershipStatus::Suspended->value], ['status' => MembershipStatus::Active->value]),
                actor: $actor,
            );
        });
    }
}
