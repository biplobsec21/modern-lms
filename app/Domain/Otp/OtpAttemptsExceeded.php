<?php

declare(strict_types=1);

namespace App\Domain\Otp;

use App\Domain\DomainException;

/**
 * Too many wrong codes were submitted for one passcode. It has been
 * invalidated; a new one must be requested.
 */
class OtpAttemptsExceeded extends DomainException
{
    public static function requestNewCode(): self
    {
        return new self('Too many incorrect codes. Request a new code.');
    }
}
