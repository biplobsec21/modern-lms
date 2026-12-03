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
 * An owner turns a support request down, optionally with a note the
 * requester sees (PRV-16).
 */
class DenySupportGrant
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
    public function handle(User $owner, Organization $organization, SupportGrant $grant, ?string $note = null): SupportGrant
    {
        return DB::transaction(function () use ($owner, $organization, $grant, $note): SupportGrant {
            $grant = DecidesSupportGrants::lockPending($this->grants, $this->access, $owner, $organization, $grant);

            $grant->forceFill([
                'status' => SupportGrantStatus::Denied,
                'decided_by' => $owner->id,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);
            $this->grants->save($organization, $grant);

            $this->audit->record(
                $organization,
                AuditAction::SupportDenied,
                AuditSubject::for($grant),
                AuditChanges::between(['state' => SupportGrantState::Pending], ['state' => SupportGrantState::Denied]),
                reason: $note,
                actor: $owner,
            );

            return $grant;
        });
    }
}
