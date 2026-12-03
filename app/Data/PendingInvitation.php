<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Invitation;
use App\Models\User;
use App\Support\Tenancy\InvitationCodes;

/**
 * An invitation as its invitee sees it. The code is included because only
 * the invitee receives these props and needs it to respond (SEC-16).
 */
final readonly class PendingInvitation
{
    /**
     * @param  array{name: string, slug: string}  $organization
     */
    public function __construct(
        public string $code,
        public string $inviterName,
        public array $organization,
        public ?string $role,
        public ?string $expiresAt,
    ) {}

    public static function from(Invitation $invitation): self
    {
        return new self(
            code: $invitation->code,
            inviterName: $invitation->inviter->name,
            organization: [
                'name' => $invitation->organization->name,
                'slug' => $invitation->organization->slug,
            ],
            role: $invitation->role === null ? null : RoleOption::from($invitation->role, withPermissions: false)->name,
            expiresAt: $invitation->expires_at?->toISOString(),
        );
    }

    /**
     * @return list<self>
     */
    public static function for(User $user): array
    {
        return array_values(app(InvitationCodes::class)->pendingFor($user)
            ->map(fn (Invitation $invitation) => self::from($invitation))
            ->all());
    }
}
