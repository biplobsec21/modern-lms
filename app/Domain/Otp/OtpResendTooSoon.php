<?php

declare(strict_types=1);

namespace App\Domain\Otp;

use App\Domain\DomainException;

/**
 * Another passcode was requested before the resend waiting time had passed.
 */
class OtpResendTooSoon extends DomainException
{
    public static function waitFor(int $seconds): self
    {
        return new self('Please wait :seconds seconds before requesting another code.', ['seconds' => max(1, $seconds)]);
    }

    public function retryAfterSeconds(): int
    {
        return (int) $this->replacements()['seconds'];
    }
}
