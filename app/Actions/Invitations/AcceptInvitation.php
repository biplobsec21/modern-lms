<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Enums\AuditAction;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class AcceptInvitation
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Join the organization of an invitation addressed to the user.
     *
     * The caller checks that the invitation is pending and the user's, and
     * runs this inside the invitation's organization.
     */
    public function handle(User $user, Invitation $invitation): Organization
    {
        $organization = $invitation->organization;

        DB::transaction(function () use ($user, $invitation, $organization): void {
            $joined = $organization->memberships()->where('user_id', $user->id)->doesntExist();

            if ($joined) {
                $organization->addMember($user, $invitation->role);
            }

            $invitation->update(['accepted_at' => now()]);

            $this->audit->record(
                $organization,
                AuditAction::InvitationAccepted,
                AuditSubject::for($invitation),
                metadata: ['role' => $invitation->role?->name, 'already_member' => ! $joined],
                actor: $user,
            );

            if ($joined) {
                $this->audit->record(
                    $organization,
                    AuditAction::MemberJoined,
                    AuditSubject::for($user),
                    AuditChanges::between([], ['role' => $invitation->role?->name]),
                    metadata: ['invitation' => $invitation->public_id],
                    actor: $user,
                );
            }
        });

        return $organization;
    }
}
