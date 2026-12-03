<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Domain\Access\AccessDenied;
use App\Domain\Invitations\CannotInvite;
use App\Enums\AuditAction;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Notifications\Organizations\OrganizationInvitation;
use App\Support\Access\Guard;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Invitations\Invitees;
use Illuminate\Support\Facades\DB;

class CreateInvitation
{
    public const int VALID_DAYS = 3;

    public function __construct(
        private readonly AuditLog $audit,
        private readonly Guard $guard,
        private readonly Invitees $invitees,
    ) {}

    /**
     * Invite an existing account to join the organization with a role.
     *
     * The caller authorizes the actor; the role must be one the actor may
     * grant (ROL-06). The invitee's row is locked so two simultaneous
     * invitations cannot both pass the pending check. The notice is sent
     * only once the invitation and its audit entry are committed (AUD-01).
     *
     * @throws AccessDenied
     * @throws CannotInvite
     */
    public function handle(User $actor, Organization $organization, User $invitee, Role $role): Invitation
    {
        $invitation = DB::transaction(function () use ($actor, $organization, $invitee, $role): Invitation {
            $this->guard->assertCanGrant($actor, $organization, $role);

            $invitee = User::query()->whereKey($invitee->id)->lockForUpdate()->firstOrFail();
            $this->invitees->assertInvitable($organization, $invitee);

            $invitation = $organization->invitations()->create([
                'invitee_id' => $invitee->id,
                'mobile' => $invitee->mobile,
                'role_id' => $role->id,
                'invited_by' => $actor->id,
                'expires_at' => now()->addDays(self::VALID_DAYS),
                'last_sent_at' => now(),
            ]);

            // Named by public id and mobile, never by the secret code.
            $this->audit->record(
                $organization,
                AuditAction::InvitationCreated,
                AuditSubject::for($invitation),
                AuditChanges::between([], ['mobile' => $invitation->mobile, 'role' => $role->name]),
                metadata: ['expires_at' => $invitation->expires_at],
                actor: $actor,
            );

            return $invitation;
        });

        DB::afterCommit(fn () => $invitation->invitee->notify(new OrganizationInvitation($invitation)));

        return $invitation;
    }
}
