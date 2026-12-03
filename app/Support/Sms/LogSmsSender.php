<?php

declare(strict_types=1);

namespace App\Support\Sms;

use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Development driver: writes the whole message to the application log instead
 * of sending it. This is the only place a passcode may reach a log, so it
 * refuses to run in production.
 */
final readonly class LogSmsSender implements SmsSender
{
    public function __construct(private LoggerInterface $logger, private string $environment) {}

    public function send(string $mobileE164, string $message): void
    {
        if ($this->environment === 'production') {
            throw new RuntimeException('The "log" SMS driver must not be used in production. Set SMS_DRIVER to a real provider.');
        }

        $this->logger->info("SMS to {$mobileE164}: {$message}");
    }
}
