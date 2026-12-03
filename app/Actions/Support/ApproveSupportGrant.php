<?php

declare(strict_types=1);

namespace App\Actions\Support;

use App\Domain\Support\SupportGrantRefused;
use App\Enums\AuditAction;
use App\Enums\SupportGrantState;
use App\Enums\SupportGrantStatus;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Platform\SupportGrants;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * An owner lets platform staff in (PRV-16). The time box starts now, not
 * when the request was made.
 */
class ApproveSupportGrant
{
    public function __construct(
        private readonly SupportGrants $grants,
        private readonly Access $access,
        private readonly AuditLog $audit,
    ) {}

    /**
     * @throws SupportGrantRefused
     * @throws AuthorizationException
     */
    public function handle(User $owner, Organization $organization, SupportGrant $grant): SupportGrant
    {
        return DB::transaction(function () use ($owner, $organization, $grant): SupportGrant {
            $grant = DecidesSupportGrants::lockPending($this->grants, $this->access, $owner, $organization, $grant);

            $grant->forceFill([
                'status' => SupportGrantStatus::Approved,
                'decided_by' => $owner->id,
                'decided_at' => now(),
                'starts_at' => now(),
                'ends_at' => now()->addHours($grant->duration_hours),
            ]);
            $this->grants->save($organization, $grant);

            $this->audit->record(
                $organization,
                AuditAction::SupportApproved,
                AuditSubject::for($grant),
                AuditChanges::between(['state' => SupportGrantState::Pending], [
                    'state' => SupportGrantState::Active,
                    'starts_at' => $grant->starts_at?->toJSON(),
                    'ends_at' => $grant->ends_at?->toJSON(),
                ]),
                actor: $owner,
            );

            return $grant;
        });
    }
}
