<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Domain\Organizations\StatusChangeRefused;
use App\Enums\AuditAction;
use App\Enums\OrganizationStatus;
use App\Enums\SupportGrantEndReason;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Platform\SupportGrants;
use Illuminate\Support\Facades\DB;

/**
 * A platform administrator suspends, reactivates or archives an organization
 * (ORG-01). Nothing is deleted or detached (ORG-08): members see the change
 * on their next request, and suspending or archiving ends open support
 * grants. The change is recorded in the organization's own history.
 */
class ChangeOrganizationStatus
{
    public function __construct(
        private readonly SupportGrants $grants,
        private readonly AuditLog $audit,
    ) {}

    /**
     * @throws StatusChangeRefused
     */
    public function handle(User $actor, Organization $organization, OrganizationStatus $target, ?string $reason = null): Organization
    {
        if ($target->needsReason() && ($reason === null || trim($reason) === '')) {
            throw StatusChangeRefused::reasonRequired();
        }

        return DB::transaction(function () use ($actor, $organization, $target, $reason): Organization {
            /** @var Organization $organization */
            $organization = Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $previous = $organization->status;

            if (! $previous->canMoveTo($target)) {
                throw StatusChangeRefused::notAllowed($previous, $target);
            }

            $organization->forceFill([
                'status' => $target,
                'status_changed_at' => now(),
                'status_changed_by' => $actor->id,
            ])->save();

            $this->audit->record(
                $organization,
                $target->auditAction(),
                AuditSubject::for($organization),
                AuditChanges::between(['status' => $previous], ['status' => $target]),
                reason: $reason,
                actor: $actor,
            );

            if ($target !== OrganizationStatus::Active) {
                $this->endOpenGrants($actor, $organization);
            }

            return $organization;
        });
    }

    private function endOpenGrants(User $actor, Organization $organization): void
    {
        foreach ($this->grants->lockOpen($organization) as $grant) {
            $before = $grant->state();
            $this->grants->close($organization, $grant, SupportGrantEndReason::OrganizationStatus, $actor);

            $this->audit->record(
                $organization,
                AuditAction::SupportEnded,
                AuditSubject::for($grant),
                AuditChanges::between(['state' => $before], ['state' => $grant->state()]),
                metadata: ['end_reason' => SupportGrantEndReason::OrganizationStatus->value],
                actor: $actor,
            );
        }
    }
}
