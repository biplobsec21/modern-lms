<?php

declare(strict_types=1);

namespace App\Support\Demo;

use RuntimeException;

/**
 * Boot guard: demo settings must never be present in production.
 *
 * A fixed passcode or shared password in production would be a back door, so
 * the application refuses to start rather than trusting other checks.
 */
final readonly class AssertDemoModeIsSafe
{
    /**
     * @param  mixed  $enabled  Value of demo.enabled (DEMO_MODE)
     * @param  mixed  $password  Value of demo.password (DEMO_USER_PASSWORD)
     * @param  mixed  $otp  Value of demo.otp (DEMO_OTP)
     *
     * @throws RuntimeException
     */
    public function __invoke(string $environment, mixed $enabled, #[\SensitiveParameter] mixed $password, #[\SensitiveParameter] mixed $otp): void
    {
        if ($environment !== 'production') {
            return;
        }

        $present = array_keys(array_filter([
            'DEMO_MODE' => filter_var($enabled, FILTER_VALIDATE_BOOL),
            'DEMO_USER_PASSWORD' => $this->isSet($password),
            'DEMO_OTP' => $this->isSet($otp),
        ]));

        if ($present === []) {
            return;
        }

        throw new RuntimeException(sprintf(
            'Demo mode must not be configured in production. Remove %s from the environment.',
            implode(', ', $present),
        ));
    }

    private function isSet(mixed $value): bool
    {
        return $value !== null && $value !== false && (! is_string($value) || trim($value) !== '');
    }
}
