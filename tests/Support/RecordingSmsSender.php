<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Sms\SmsSender;
use RuntimeException;

/**
 * Stands in for an external SMS provider: keeps what it was asked to send.
 */
final class RecordingSmsSender implements SmsSender
{
    /** @var list<array{mobile: string, message: string}> */
    public array $sent = [];

    public function send(string $mobileE164, string $message): void
    {
        $this->sent[] = ['mobile' => $mobileE164, 'message' => $message];
    }

    /**
     * The passcode in the most recent message to the given number.
     */
    public function lastCodeFor(string $mobileE164): string
    {
        foreach (array_reverse($this->sent) as $sms) {
            if ($sms['mobile'] === $mobileE164 && preg_match('/\b(\d{4,10})\b/', $sms['message'], $matches) === 1) {
                return $matches[1];
            }
        }

        throw new RuntimeException("No passcode message was sent to {$mobileE164}.");
    }
}
