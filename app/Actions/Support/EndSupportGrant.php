<?php

declare(strict_types=1);

namespace App\Actions\Support;

use App\Domain\Support\SupportGrantRefused;
use App\Enums\AuditAction;
use App\Enums\SupportGrantEndReason;
use App\Enums\SupportGrantState;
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
 * An owner ends an active grant before its end time (PRV-16). The holder's
 * next request to the organization answers "not found".
 */
class EndSupportGrant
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
            $grant = DecidesSupportGrants::lockAsOwner($this->grants, $this->access, $owner, $organization, $grant);

            if ($grant->state() !== SupportGrantState::Active) {
                throw SupportGrantRefused::notActive();
            }

            $this->grants->close($organization, $grant, SupportGrantEndReason::Owner, $owner);

            $this->audit->record(
                $organization,
                AuditAction::SupportEnded,
                AuditSubject::for($grant),
                AuditChanges::between(['state' => SupportGrantState::Active], ['state' => SupportGrantState::Ended]),
                metadata: ['end_reason' => SupportGrantEndReason::Owner->value],
                actor: $owner,
            );

            return $grant;
        });
    }
}
