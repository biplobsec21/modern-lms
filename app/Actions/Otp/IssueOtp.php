<?php

declare(strict_types=1);

namespace App\Actions\Otp;

use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\OtpCodeGenerator;
use App\Domain\Otp\OtpPurpose;
use App\Domain\Otp\OtpRequestLimitReached;
use App\Domain\Otp\OtpResendTooSoon;
use App\Domain\Otp\OtpRules;
use App\Jobs\Otp\SendOtpSms;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Support\Demo\DemoMode;
use App\Support\Otp\OtpCodeHasher;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class IssueOtp
{
    public function __construct(
        private readonly OtpRules $rules,
        private readonly OtpCodeGenerator $generator,
        private readonly OtpCodeHasher $hasher,
        private readonly RateLimiter $limiter,
        private readonly DemoMode $demo,
    ) {}

    /**
     * Issue a passcode for one mobile number and purpose and queue its delivery.
     *
     * Any earlier unused passcode for the same number and purpose stops working.
     * The message is sent after the surrounding transaction commits; demo
     * numbers get a passcode record but are never messaged.
     *
     * @param  string|null  $ip  Address of the requester, when there is one, for the per-address limit.
     * @param  bool  $deliver  False records the passcode without messaging anyone. A flow that must not
     *                         reveal whether a number has an account uses this for numbers that have none,
     *                         so limits, waiting times and verification behave exactly as for a real one.
     *
     * @throws OtpRequestLimitReached
     * @throws OtpResendTooSoon
     */
    public function handle(MobileNumber $mobile, OtpPurpose $purpose, ?User $user = null, ?string $ip = null, bool $deliver = true): OtpChallenge
    {
        $e164 = $mobile->e164();
        $limits = $this->limits($e164, $ip);

        foreach ($limits as [$key, $maxRequests]) {
            if ($this->limiter->tooManyAttempts($key, $maxRequests)) {
                throw OtpRequestLimitReached::waitFor($this->limiter->availableIn($key));
            }
        }

        // Serializes concurrent requests for the same number and purpose, including the very first one.
        return Cache::lock("otp:issue:{$purpose->value}:{$e164}", 10)->block(5, fn (): OtpChallenge => DB::transaction(
            function () use ($e164, $purpose, $user, $ip, $limits, $deliver): OtpChallenge {
                $now = Date::now();

                $latest = OtpChallenge::query()->forMobile($e164, $purpose)->latest('id')->lockForUpdate()->first();

                if ($latest !== null && ! $this->rules->resendAllowed($latest->last_sent_at, $now)) {
                    throw OtpResendTooSoon::waitFor($this->rules->secondsUntilResend($latest->last_sent_at, $now));
                }

                OtpChallenge::query()->forMobile($e164, $purpose)->active()->update(['invalidated_at' => $now]);

                $code = $this->generator->generate($this->rules->codeLength);

                $challenge = OtpChallenge::query()->create([
                    'user_id' => $user?->id,
                    'mobile' => $e164,
                    'purpose' => $purpose,
                    'code_hash' => $this->hasher->hash($code, $e164, $purpose->value),
                    'expires_at' => $this->rules->expiresAt($now),
                    'attempts' => 0,
                    'last_sent_at' => $now,
                    'ip_address' => $ip,
                ]);

                // Only issued passcodes count towards the request limits.
                foreach ($limits as [$key, , $windowSeconds]) {
                    $this->limiter->hit($key, $windowSeconds);
                }

                if ($deliver && ! $this->demo->isDemoMobile($e164)) {
                    SendOtpSms::dispatch($challenge->id, $e164, $this->message($code));
                }

                return $challenge;
            },
        ));
    }

    /**
     * @return list<array{string, int, int}> Limiter key, maximum requests, window in seconds.
     */
    private function limits(string $e164, ?string $ip): array
    {
        $limits = [[
            "otp:mobile:{$e164}",
            config()->integer('otp.limits.per_mobile.max_requests'),
            config()->integer('otp.limits.per_mobile.window_seconds'),
        ]];

        if ($ip !== null && $ip !== '') {
            $limits[] = [
                "otp:ip:{$ip}",
                config()->integer('otp.limits.per_ip.max_requests'),
                config()->integer('otp.limits.per_ip.window_seconds'),
            ];
        }

        return $limits;
    }

    private function message(#[\SensitiveParameter] string $code): string
    {
        return __('Your :app verification code is :code. It expires in :minutes minutes.', [
            'app' => config()->string('app.name'),
            'code' => $code,
            'minutes' => (int) ceil($this->rules->expiresInSeconds / 60),
        ]);
    }
}
