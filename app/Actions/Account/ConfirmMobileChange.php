<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Actions\Otp\VerifyOtp;
use App\Actions\Users\TranslatesUniqueViolations;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\InvalidOtp;
use App\Domain\Otp\OtpAttemptsExceeded;
use App\Domain\Otp\OtpExpired;
use App\Domain\Otp\OtpPurpose;
use App\Domain\Users\MobileNumberTaken;
use App\Enums\AuditAction;
use App\Events\Account\MobileNumberChanged;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Auth\UserSessions;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

class ConfirmMobileChange
{
    use TranslatesUniqueViolations;

    public function __construct(
        private readonly VerifyOtp $verifyOtp,
        private readonly UserSessions $sessions,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Move the user's account to a new mobile number, after the passcode sent
     * to that number proved the user controls it. Other sessions end (ACC-11).
     *
     * @throws InvalidOtp
     * @throws OtpExpired
     * @throws OtpAttemptsExceeded
     * @throws MobileNumberTaken
     */
    public function handle(User $user, MobileNumber $newMobile, #[SensitiveParameter] string $code): User
    {
        // Outside the transaction: a wrong attempt must stay counted.
        $challenge = $this->verifyOtp->handle($newMobile, OtpPurpose::ChangeMobile, $code);

        // Passcodes are kept per number, so one requested by somebody else
        // for the same number must not move this account.
        if ($challenge->user_id !== $user->id) {
            throw InvalidOtp::incorrect();
        }

        return $this->translatingUniqueViolations(fn (): User => DB::transaction(function () use ($user, $newMobile): User {
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $previousMobile = $user->mobile;

            // The number may have been taken since the passcode was requested.
            if (User::query()->where('mobile', $newMobile->e164())->whereKeyNot($user->id)->exists()) {
                throw MobileNumberTaken::byAnotherAccount();
            }

            $user->forceFill([
                'mobile' => $newMobile->e164(),
                'mobile_verified_at' => Date::now(),
            ])->save();

            if ($previousMobile !== $user->mobile) {
                $this->sessions->endOthers($user);

                MobileNumberChanged::dispatch($user->id, $previousMobile, $user->mobile);

                $this->audit->recordPlatform(
                    AuditAction::MobileChanged,
                    AuditSubject::for($user),
                    AuditChanges::between(['mobile' => $previousMobile], ['mobile' => $user->mobile]),
                    metadata: ['sessions_ended' => true],
                    actor: $user,
                );
            }

            return $user;
        }));
    }
}
