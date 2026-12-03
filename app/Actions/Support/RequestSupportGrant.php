<?php

declare(strict_types=1);

namespace App\Actions\Support;

use App\Domain\Support\SupportGrantRefused;
use App\Enums\AuditAction;
use App\Enums\SupportGrantStatus;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;
use App\Notifications\Support\SupportAccessRequested;
use App\Support\Access\MemberRoles;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Platform\SupportGrants;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

/**
 * Platform staff ask to look at one organization (PRV-16): a reason and a
 * duration of at most 24 hours. Nothing opens until an owner approves.
 */
class RequestSupportGrant
{
    public function __construct(
        private readonly SupportGrants $grants,
        private readonly MemberRoles $roles,
        private readonly AuditLog $audit,
    ) {}

    /**
     * @throws SupportGrantRefused
     */
    public function handle(User $requester, Organization $organization, string $reason, int $hours): SupportGrant
    {
        if ($hours < 1 || $hours > SupportGrant::MAX_HOURS) {
            throw new InvalidArgumentException('A support grant lasts 1 to '.SupportGrant::MAX_HOURS.' hours.');
        }

        return DB::transaction(function () use ($requester, $organization, $reason, $hours): SupportGrant {
            // One open grant per person and organization: requests from the
            // same person queue behind this lock.
            $requester = User::query()->lockForUpdate()->findOrFail($requester->id);
            $organization = Organization::query()->findOrFail($organization->id);

            if (! $requester->isPlatformStaff()) {
                throw SupportGrantRefused::notPlatformStaff();
            }

            if (! $organization->isActive()) {
                throw SupportGrantRefused::organizationNotActive();
            }

            if ($this->grants->openFor($requester, $organization) !== null) {
                throw SupportGrantRefused::alreadyOpen();
            }

            $grant = new SupportGrant;
            $grant->forceFill([
                'organization_id' => $organization->id,
                'requested_by' => $requester->id,
                'reason' => $reason,
                'duration_hours' => $hours,
                'requested_at' => now(),
                'status' => SupportGrantStatus::Pending,
            ]);
            $this->grants->save($organization, $grant);
            $grant->setRelation('requester', $requester);

            $this->audit->record(
                $organization,
                AuditAction::SupportRequested,
                AuditSubject::for($grant),
                AuditChanges::between([], ['duration_hours' => $hours]),
                reason: $reason,
                actor: $requester,
            );

            $owners = $this->roles->activeOwners($organization);
            $notification = new SupportAccessRequested($requester->name, $organization->name, $organization->slug, $reason, $hours);

            DB::afterCommit(fn () => Notification::send($owners, $notification));

            return $grant;
        });
    }
}
