<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\Otp\IssueOtp;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\OtpPurpose;
use App\Domain\Otp\OtpRequestLimitReached;
use App\Domain\Otp\OtpResendTooSoon;
use App\Models\User;

class RequestPasswordReset
{
    public function __construct(private readonly IssueOtp $issueOtp) {}

    /**
     * Send a password-reset passcode to the mobile number when it belongs to
     * an account, without telling the caller whether it does.
     *
     * A number with no account gets a passcode record that is never sent and
     * can never reset anything. Waiting times, request limits and wrong-code
     * handling therefore behave the same for every number, and a refused
     * request (too soon, too many) is swallowed: the outcome is always "done".
     */
    public function handle(MobileNumber $mobile, ?string $ip = null): void
    {
        $user = User::query()->where('mobile', $mobile->e164())->first();

        try {
            $this->issueOtp->handle($mobile, OtpPurpose::ResetPassword, $user, $ip, deliver: $user !== null);
        } catch (OtpResendTooSoon|OtpRequestLimitReached) {
            // Deliberately silent; see above.
        }
    }
}
