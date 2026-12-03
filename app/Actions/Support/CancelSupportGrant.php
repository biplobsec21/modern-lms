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
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Platform\SupportGrants;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * The requester withdraws a pending request or gives up an active grant
 * (PRV-16). Only their own: anyone else's grant is "not found".
 */
class CancelSupportGrant
{
    public function __construct(
        private readonly SupportGrants $grants,
        private readonly AuditLog $audit,
    ) {}

    /**
     * @throws SupportGrantRefused
     */
    public function handle(User $requester, SupportGrant $grant): SupportGrant
    {
        if ($grant->requested_by !== $requester->id) {
            throw (new ModelNotFoundException)->setModel(SupportGrant::class);
        }

        /** @var Organization $organization */
        $organization = Organization::query()->findOrFail($grant->organization_id);

        return DB::transaction(function () use ($requester, $organization, $grant): SupportGrant {
            $grant = $this->grants->lock($grant);
            $state = $grant->state();

            if (! $state->isOpen()) {
                throw SupportGrantRefused::notCancellable();
            }

            $this->grants->close($organization, $grant, SupportGrantEndReason::Requester, $requester);
            $grant->setRelation('requester', $requester);

            $this->audit->record(
                $organization,
                $state === SupportGrantState::Pending ? AuditAction::SupportCancelled : AuditAction::SupportEnded,
                AuditSubject::for($grant),
                AuditChanges::between(['state' => $state], ['state' => $grant->state()]),
                metadata: ['end_reason' => SupportGrantEndReason::Requester->value],
                actor: $requester,
            );

            return $grant;
        });
    }
}
