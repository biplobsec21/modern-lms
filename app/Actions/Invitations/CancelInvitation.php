<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Enums\AuditAction;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class CancelInvitation
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Withdraw a pending invitation. The caller authorizes the actor.
     */
    public function handle(User $actor, Organization $organization, Invitation $invitation): void
    {
        DB::transaction(function () use ($actor, $organization, $invitation): void {
            $invitation->delete();

            $this->audit->record(
                $organization,
                AuditAction::InvitationCancelled,
                AuditSubject::for($invitation),
                metadata: ['role' => $invitation->role?->name],
                actor: $actor,
            );
        });
    }
}
