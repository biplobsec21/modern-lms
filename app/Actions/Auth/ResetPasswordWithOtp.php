<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\Otp\VerifyOtp;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\InvalidOtp;
use App\Domain\Otp\OtpAttemptsExceeded;
use App\Domain\Otp\OtpExpired;
use App\Domain\Otp\OtpPurpose;
use App\Enums\AuditAction;
use App\Events\Auth\PasswordResetByOtp;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Auth\UserSessions;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SensitiveParameter;

class ResetPasswordWithOtp
{
    public function __construct(
        private readonly VerifyOtp $verifyOtp,
        private readonly UserSessions $sessions,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Set a new password for the account that owns the mobile number, after
     * the passcode sent to that number proved control of it.
     *
     * The caller validates the strength of the new password. The passcode is
     * consumed even when no account can be reset with it, and a number with
     * no account fails exactly like a wrong code.
     *
     * @throws InvalidOtp
     * @throws OtpExpired
     * @throws OtpAttemptsExceeded
     */
    public function handle(MobileNumber $mobile, #[SensitiveParameter] string $code, #[SensitiveParameter] string $password): User
    {
        // Outside the transaction: a wrong attempt must stay counted.
        $challenge = $this->verifyOtp->handle($mobile, OtpPurpose::ResetPassword, $code);

        return DB::transaction(function () use ($mobile, $challenge, $password): User {
            $user = User::query()->where('mobile', $mobile->e164())->lockForUpdate()->first();

            // The passcode must have been issued to this very account: not to
            // a number without one, nor to a previous owner of the number.
            if ($user === null || $challenge->user_id !== $user->id) {
                throw InvalidOtp::incorrect();
            }

            $user->forceFill([
                'password' => $password,
                'must_change_password' => false,
                // Receiving the passcode proved possession of the number.
                'mobile_verified_at' => $user->mobile_verified_at ?? Date::now(),
                // Ends "remember me" sign-ins made with the old password.
                'remember_token' => Str::random(60),
            ])->save();

            $this->sessions->end($user->id);

            $this->audit->recordPlatform(
                AuditAction::PasswordResetByPasscode,
                AuditSubject::for($user),
                ['password' => ['from' => AuditChanges::REDACTED, 'to' => AuditChanges::REDACTED]],
                metadata: ['sessions_ended' => true],
                actor: $user,
            );

            PasswordResetByOtp::dispatch($user->id);

            return $user;
        });
    }
}
