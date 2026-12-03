<?php

declare(strict_types=1);

namespace App\Domain\Invitations;

use App\Domain\DomainException;

/**
 * An invitation goes only to an existing account that is not yet in the
 * organization and has no invitation pending there (ORG-06).
 */
final class CannotInvite extends DomainException
{
    public static function noAccount(): self
    {
        return new self('No account uses this mobile number. Add the person as a new user instead.');
    }

    public static function alreadyMember(): self
    {
        return new self('This person is already a member of the organization.');
    }

    public static function membershipSuspended(): self
    {
        return new self('This person\'s membership is suspended. Reinstate them instead.');
    }

    public static function alreadyPending(): self
    {
        return new self('An invitation is already pending for this person.');
    }
}
