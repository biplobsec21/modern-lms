<?php

declare(strict_types=1);

namespace App\Support\Sms;

use RuntimeException;
use Throwable;

/**
 * A passcode message could not be handed to the SMS driver.
 *
 * It identifies the attempt only. The driver's own exception is deliberately
 * not chained or quoted: its message or trace may contain the message text,
 * and with it the passcode.
 */
final class SmsDeliveryFailed extends RuntimeException
{
    public static function forChallenge(int $challengeId, Throwable $cause): self
    {
        return new self(sprintf('SMS delivery failed for passcode challenge #%d (%s).', $challengeId, $cause::class));
    }
}
