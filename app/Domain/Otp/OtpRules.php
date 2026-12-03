<?php

declare(strict_types=1);

namespace App\Domain\Otp;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * The time and attempt rules of a one-time passcode.
 */
final readonly class OtpRules
{
    public function __construct(
        public int $codeLength,
        public int $expiresInSeconds,
        public int $maxAttempts,
        public int $resendAfterSeconds,
    ) {
        if ($codeLength < 4 || $codeLength > 10) {
            throw new InvalidArgumentException('A passcode must have between 4 and 10 digits.');
        }

        if ($expiresInSeconds < 1 || $maxAttempts < 1 || $resendAfterSeconds < 0) {
            throw new InvalidArgumentException('Passcode expiry and attempt limits must be positive.');
        }
    }

    /**
     * When a passcode issued at the given moment stops being accepted.
     */
    public function expiresAt(DateTimeInterface $issuedAt): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($issuedAt)->modify("+{$this->expiresInSeconds} seconds");
    }

    /**
     * A passcode is accepted strictly before its expiry time.
     */
    public function isExpired(DateTimeInterface $expiresAt, DateTimeInterface $now): bool
    {
        return $now->getTimestamp() >= $expiresAt->getTimestamp();
    }

    /**
     * How many more wrong codes a passcode tolerates after the given number of wrong attempts.
     */
    public function attemptsLeft(int $attempts): int
    {
        return max(0, $this->maxAttempts - $attempts);
    }

    /**
     * Seconds still to wait before another passcode may be sent (0 when none).
     */
    public function secondsUntilResend(DateTimeInterface $lastSentAt, DateTimeInterface $now): int
    {
        return max(0, $lastSentAt->getTimestamp() + $this->resendAfterSeconds - $now->getTimestamp());
    }

    public function resendAllowed(DateTimeInterface $lastSentAt, DateTimeInterface $now): bool
    {
        return $this->secondsUntilResend($lastSentAt, $now) === 0;
    }
}
