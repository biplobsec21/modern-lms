<?php

declare(strict_types=1);

namespace App\Actions\Otp;

use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\OtpPurpose;
use App\Domain\Otp\OtpRules;
use App\Models\OtpChallenge;
use Illuminate\Support\Facades\Date;

class GetOtpResendWait
{
    public function __construct(private readonly OtpRules $rules) {}

    /**
     * Seconds until another passcode may be requested for the mobile number
     * and purpose (0 when one may be requested now).
     */
    public function handle(MobileNumber $mobile, OtpPurpose $purpose): int
    {
        $latest = OtpChallenge::query()->forMobile($mobile->e164(), $purpose)->latest('id')->first();

        return $latest === null ? 0 : $this->rules->secondsUntilResend($latest->last_sent_at, Date::now());
    }
}
