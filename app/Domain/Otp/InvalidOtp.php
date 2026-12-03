<?php

declare(strict_types=1);

namespace App\Domain\Otp;

use App\Domain\DomainException;

/**
 * The submitted code does not match a usable passcode for this mobile number
 * and purpose: it is wrong, was already used, was replaced, or was issued for
 * something else.
 */
class InvalidOtp extends DomainException
{
    public static function incorrect(): self
    {
        return new self('The code is incorrect or no longer valid.');
    }
}
