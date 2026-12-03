<?php

declare(strict_types=1);

namespace App\Domain\Otp;

use App\Domain\DomainException;

/**
 * Too many passcodes were requested for one mobile number or from one
 * address inside the time window.
 */
class OtpRequestLimitReached extends DomainException
{
    public static function waitFor(int $seconds): self
    {
        return new self('Too many codes have been requested. Try again in :seconds seconds.', ['seconds' => max(1, $seconds)]);
    }

    public function retryAfterSeconds(): int
    {
        return (int) $this->replacements()['seconds'];
    }
}
