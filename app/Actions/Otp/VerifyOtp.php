<?php

declare(strict_types=1);

namespace App\Actions\Otp;

use App\Domain\DomainException;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\InvalidOtp;
use App\Domain\Otp\OtpAttemptsExceeded;
use App\Domain\Otp\OtpExpired;
use App\Domain\Otp\OtpPurpose;
use App\Domain\Otp\OtpRules;
use App\Models\OtpChallenge;
use App\Support\Demo\DemoMode;
use App\Support\Otp\OtpCodeHasher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class VerifyOtp
{
    public function __construct(
        private readonly OtpRules $rules,
        private readonly OtpCodeHasher $hasher,
        private readonly DemoMode $demo,
        private readonly Application $app,
    ) {}

    /**
     * Check a submitted code against the latest unused passcode for the mobile
     * number and purpose, and consume that passcode on success.
     *
     * A wrong code is counted, and the count is committed before the exception
     * is thrown. Call this outside your own transaction (or catch the exception
     * inside it): rolling back around it would undo the count.
     *
     * @throws InvalidOtp wrong code, or no usable passcode for this number and purpose
     * @throws OtpExpired the passcode has expired
     * @throws OtpAttemptsExceeded this wrong code used up the passcode's attempts
     */
    public function handle(MobileNumber $mobile, OtpPurpose $purpose, #[\SensitiveParameter] string $code): OtpChallenge
    {
        $e164 = $mobile->e164();
        $code = trim($code);

        $outcome = DB::transaction(function () use ($e164, $purpose, $code): OtpChallenge|DomainException {
            $now = Date::now();

            $challenge = OtpChallenge::query()->forMobile($e164, $purpose)->active()->latest('id')->lockForUpdate()->first();

            if ($challenge === null) {
                return InvalidOtp::incorrect();
            }

            if ($this->rules->isExpired($challenge->expires_at, $now)) {
                return OtpExpired::requestNewCode();
            }

            if ($this->rules->attemptsLeft($challenge->attempts) === 0) {
                $challenge->update(['invalidated_at' => $now]);

                return OtpAttemptsExceeded::requestNewCode();
            }

            $matches = $this->hasher->matches($challenge->code_hash, $code, $e164, $purpose->value);

            if (! $matches && ! $this->isDemoPasscode($code)) {
                $attempts = $challenge->attempts + 1;
                $exhausted = $this->rules->attemptsLeft($attempts) === 0;

                $challenge->update([
                    'attempts' => $attempts,
                    'invalidated_at' => $exhausted ? $now : null,
                ]);

                return $exhausted ? OtpAttemptsExceeded::requestNewCode() : InvalidOtp::incorrect();
            }

            $challenge->update(['consumed_at' => $now]);

            return $challenge;
        });

        if ($outcome instanceof DomainException) {
            throw $outcome;
        }

        return $outcome;
    }

    /**
     * The demo passcode stands in for the issued one only outside production
     * with demo mode on. The environment is checked here as well as in
     * DemoMode, so neither check depends on the other.
     */
    private function isDemoPasscode(#[\SensitiveParameter] string $code): bool
    {
        if ($this->app->environment('production')) {
            return false;
        }

        $demoOtp = $this->demo->otp();

        return $demoOtp !== null && hash_equals($demoOtp, $code);
    }
}
