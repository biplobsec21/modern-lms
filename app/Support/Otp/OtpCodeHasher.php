<?php

declare(strict_types=1);

namespace App\Support\Otp;

/**
 * Turns a passcode into the non-reversible form that is stored.
 *
 * A short numeric code has too little entropy for a plain hash, so the hash is
 * keyed with the application key and bound to the mobile number and purpose.
 */
final readonly class OtpCodeHasher
{
    public function __construct(#[\SensitiveParameter] private string $key) {}

    public function hash(#[\SensitiveParameter] string $code, string $mobileE164, string $purpose): string
    {
        return hash_hmac('sha256', $purpose.'|'.$mobileE164.'|'.$code, $this->key);
    }

    /**
     * Constant-time check of a submitted code against a stored hash.
     */
    public function matches(string $storedHash, #[\SensitiveParameter] string $code, string $mobileE164, string $purpose): bool
    {
        return hash_equals($storedHash, $this->hash($code, $mobileE164, $purpose));
    }
}
