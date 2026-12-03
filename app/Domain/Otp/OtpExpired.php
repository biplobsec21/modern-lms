<?php

declare(strict_types=1);

namespace App\Domain\Otp;

use App\Domain\DomainException;

/**
 * The passcode was submitted after its expiry time; a new one must be requested.
 */
class OtpExpired extends DomainException
{
    public static function requestNewCode(): self
    {
        return new self('The code has expired. Request a new code.');
    }
}
