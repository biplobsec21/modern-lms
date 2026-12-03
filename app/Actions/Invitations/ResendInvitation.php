<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Domain\Access\AccessDenied;
use App\Domain\Invitations\CannotResend;
use App\Enums\AuditAction;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\Organizations\OrganizationInvitation;
use App\Support\Access\Guard;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class ResendInvitation
{
    public const int COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly AuditLog $audit,
        private readonly Guard $guard,
    ) {}

    /**
     * Send an invitation again with a new code and expiry (ORG-06).
     *
     * The new code makes earlier links stop working. The role is checked
     * again, since the actor's own permissions may have changed. The caller
     * authorizes the actor.
     *
     * @throws AccessDenied
     * @throws CannotResend
     */
    public function handle(User $actor, Organization $organization, Invitation $invitation): Invitation
    {
        DB::transaction(function () use ($actor, $organization, $invitation): void {
            $invitation = Invitation::query()->whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if ($invitation->isAccepted()) {
                throw CannotResend::alreadyAccepted();
            }

            // Whole seconds left, rounded up, so the message never says 0.
            $wait = $invitation->last_sent_at === null
                ? 0
                : (int) ceil(self::COOLDOWN_SECONDS - $invitation->last_sent_at->diffInSeconds(now(), absolute: true));

            if ($wait > 0) {
                throw CannotResend::tooSoon($wait);
            }

            if ($invitation->role !== null) {
                $this->guard->assertCanGrant($actor, $organization, $invitation->role);
            }

            $invitation->renewCode();
            $invitation->forceFill([
                'expires_at' => now()->addDays(CreateInvitation::VALID_DAYS),
                'last_sent_at' => now(),
            ])->save();

            // Named by public id and mobile, never by the secret code.
            $this->audit->record(
                $organization,
                AuditAction::InvitationResent,
                AuditSubject::for($invitation),
                metadata: ['expires_at' => $invitation->expires_at, 'role' => $invitation->role?->name],
                actor: $actor,
            );
        });

        $invitation->refresh();

        DB::afterCommit(fn () => $invitation->invitee->notify(new OrganizationInvitation($invitation)));

        return $invitation;
    }
}
