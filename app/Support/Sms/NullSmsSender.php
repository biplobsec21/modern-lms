<?php

declare(strict_types=1);

namespace App\Support\Sms;

/**
 * Discards every message.
 */
final readonly class NullSmsSender implements SmsSender
{
    public function send(string $mobileE164, string $message): void
    {
        //
    }
}
