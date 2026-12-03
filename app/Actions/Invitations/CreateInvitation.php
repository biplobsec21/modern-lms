<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Enums\AuditAction;
use App\Enums\OrganizationRole;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\Organizations\OrganizationInvitation;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class CreateInvitation
{
    public const int VALID_DAYS = 3;

    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Invite a person by email to join the organization with a role.
     *
     * The caller authorizes the actor. The email is sent only once the
     * invitation and its audit entry are committed (AUD-01).
     */
    public function handle(User $actor, Organization $organization, string $email, OrganizationRole $role): Invitation
    {
        $invitation = DB::transaction(function () use ($actor, $organization, $email, $role): Invitation {
            $invitation = $organization->invitations()->create([
                'email' => $email,
                'role' => $role,
                'invited_by' => $actor->id,
                'expires_at' => now()->addDays(self::VALID_DAYS),
            ]);

            // Named by public id and email, never by the secret code.
            $this->audit->record(
                $organization,
                AuditAction::InvitationCreated,
                AuditSubject::for($invitation),
                AuditChanges::between([], ['email' => $invitation->email, 'role' => $role]),
                metadata: ['expires_at' => $invitation->expires_at],
                actor: $actor,
            );

            return $invitation;
        });

        DB::afterCommit(fn () => Notification::route('mail', $invitation->email)->notify(new OrganizationInvitation($invitation)));

        return $invitation;
    }
}
