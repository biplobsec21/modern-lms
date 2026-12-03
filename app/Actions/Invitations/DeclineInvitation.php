<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Enums\AuditAction;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class DeclineInvitation
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Turn down an invitation addressed to the user.
     *
     * The caller checks that the invitation is pending and the user's, and
     * runs this inside the invitation's organization.
     */
    public function handle(User $user, Invitation $invitation): void
    {
        DB::transaction(function () use ($user, $invitation): void {
            $invitation->delete();

            $this->audit->record(
                $invitation->organization,
                AuditAction::InvitationDeclined,
                AuditSubject::for($invitation),
                metadata: ['role' => $invitation->role?->name],
                actor: $user,
            );
        });
    }
}
