<?php

declare(strict_types=1);

namespace App\Domain\Invitations;

use App\Domain\DomainException;

/**
 * An invitation is resent only while it has not been accepted, and not more
 * than once a minute.
 */
final class CannotResend extends DomainException
{
    public static function alreadyAccepted(): self
    {
        return new self('This invitation has already been accepted.');
    }

    public static function tooSoon(int $seconds): self
    {
        return new self('Please wait :seconds seconds before resending this invitation.', ['seconds' => max(1, $seconds)]);
    }
}
