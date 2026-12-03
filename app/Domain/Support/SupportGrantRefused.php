<?php

declare(strict_types=1);

namespace App\Domain\Support;

use App\Domain\DomainException;

/**
 * A support grant rule that was not met (PRV-16).
 */
class SupportGrantRefused extends DomainException
{
    public static function organizationNotActive(): self
    {
        return new self('Support access can only be requested for an active organization.');
    }

    public static function alreadyOpen(): self
    {
        return new self('You already have an open support request or grant for this organization.');
    }

    public static function notPlatformStaff(): self
    {
        return new self('Only platform staff can request support access.');
    }

    public static function notPending(): self
    {
        return new self('This request is no longer waiting for a decision.');
    }

    public static function lapsed(): self
    {
        return new self('This request has lapsed. Platform staff must request access again.');
    }

    public static function ownRequest(): self
    {
        return new self('You cannot decide on your own support request.');
    }

    public static function notActive(): self
    {
        return new self('This support access is not active.');
    }

    public static function notCancellable(): self
    {
        return new self('This support access can no longer be cancelled.');
    }
}
