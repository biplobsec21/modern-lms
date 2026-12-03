<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RequestPasswordReset;
use App\Actions\Auth\ResetPasswordWithOtp;
use App\Actions\Otp\GetOtpResendWait;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\InvalidOtp;
use App\Domain\Otp\OtpAttemptsExceeded;
use App\Domain\Otp\OtpExpired;
use App\Domain\Otp\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Password reset by one-time passcode. No response of this controller depends
 * on whether the mobile number belongs to an account.
 */
class PasswordResetController extends Controller
{
    /**
     * Session key of the number (E.164) a reset was requested for.
     */
    private const PENDING_MOBILE = 'password_reset.mobile';

    /**
     * Show the page that asks for the mobile number.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Request a passcode for the submitted mobile number.
     */
    public function store(ForgotPasswordRequest $request, RequestPasswordReset $requestPasswordReset): RedirectResponse
    {
        $mobile = $request->mobile();

        $requestPasswordReset->handle($mobile, $request->ip());

        $request->session()->put(self::PENDING_MOBILE, $mobile->e164());

        return to_route('password.reset');
    }

    /**
     * Show the page that asks for the passcode and the new password.
     */
    public function edit(Request $request, GetOtpResendWait $resendWait): Response|RedirectResponse
    {
        $mobile = $this->pendingMobile($request);

        if ($mobile === null) {
            return to_route('password.request');
        }

        return Inertia::render('auth/reset-password', [
            'mobile' => $mobile->masked(),
            'codeLength' => config()->integer('otp.length'),
            'resendAvailableIn' => $resendWait->handle($mobile, OtpPurpose::ResetPassword),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Request another passcode for the pending mobile number.
     */
    public function resend(Request $request, RequestPasswordReset $requestPasswordReset): RedirectResponse
    {
        $mobile = $this->pendingMobile($request);

        if ($mobile === null) {
            return to_route('password.request');
        }

        $requestPasswordReset->handle($mobile, $request->ip());

        // The same words whether a code was sent, the wait has not passed, a
        // limit was reached or the number has no account.
        Inertia::flash('toast', [
            'type' => 'info',
            'message' => __('If this mobile number has an account and the waiting time has passed, a new code has been sent.'),
        ]);

        return to_route('password.reset');
    }

    /**
     * Check the passcode and store the new password.
     */
    public function update(ResetPasswordRequest $request, ResetPasswordWithOtp $resetPasswordWithOtp): RedirectResponse
    {
        $mobile = $this->pendingMobile($request);

        if ($mobile === null) {
            return to_route('password.request');
        }

        try {
            $resetPasswordWithOtp->handle(
                $mobile,
                $request->string('code')->toString(),
                $request->string('password')->value(),
            );
        } catch (InvalidOtp|OtpExpired|OtpAttemptsExceeded $exception) {
            throw ValidationException::withMessages([
                'code' => __($exception->getMessage(), $exception->replacements()),
            ]);
        }

        $request->session()->forget(self::PENDING_MOBILE);

        return to_route('login')->with('status', __('Your password has been reset. Sign in with your new password.'));
    }

    private function pendingMobile(Request $request): ?MobileNumber
    {
        $pending = $request->session()->get(self::PENDING_MOBILE);

        return is_string($pending)
            ? MobileNumber::tryParse($pending, config()->string('lms.phone_region'))
            : null;
    }
}
