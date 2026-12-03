<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Actions\Otp\IssueOtp;
use App\Domain\Account\MobileChangeRejected;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\OtpPurpose;
use App\Domain\Otp\OtpRequestLimitReached;
use App\Domain\Otp\OtpResendTooSoon;
use App\Domain\Users\MobileNumberTaken;
use App\Models\OtpChallenge;
use App\Models\User;

class RequestMobileChange
{
    public function __construct(private readonly IssueOtp $issueOtp) {}

    /**
     * Send a passcode to the number a user wants to move their account to.
     *
     * Nothing on the account changes here; ConfirmMobileChange applies the
     * number once the passcode is entered. The caller has already confirmed
     * the user's current password.
     *
     * @throws MobileChangeRejected
     * @throws MobileNumberTaken
     * @throws OtpResendTooSoon
     * @throws OtpRequestLimitReached
     */
    public function handle(User $user, MobileNumber $newMobile, ?string $ip = null): OtpChallenge
    {
        if ($user->mobile === $newMobile->e164()) {
            throw MobileChangeRejected::sameAsCurrentNumber();
        }

        if (User::query()->where('mobile', $newMobile->e164())->whereKeyNot($user->id)->exists()) {
            throw MobileNumberTaken::byAnotherAccount();
        }

        return $this->issueOtp->handle($newMobile, OtpPurpose::ChangeMobile, $user, $ip);
    }
}
