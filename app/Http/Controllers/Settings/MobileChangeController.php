<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Account\ConfirmMobileChange;
use App\Actions\Account\RequestMobileChange;
use App\Actions\Otp\GetOtpResendWait;
use App\Domain\Account\MobileChangeRejected;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\InvalidOtp;
use App\Domain\Otp\OtpAttemptsExceeded;
use App\Domain\Otp\OtpExpired;
use App\Domain\Otp\OtpPurpose;
use App\Domain\Otp\OtpRequestLimitReached;
use App\Domain\Otp\OtpResendTooSoon;
use App\Domain\Users\MobileNumberTaken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ChangeMobileRequest;
use App\Http\Requests\Settings\VerifyMobileChangeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A user changes their own mobile number: confirm the password, verify the
 * new number with a passcode, and only then replace the number.
 */
class MobileChangeController extends Controller
{
    /**
     * Session key of the new number (E.164) awaiting verification.
     */
    private const PENDING_MOBILE = 'mobile_change.mobile';

    /**
     * Start a change: send a passcode to the new number.
     */
    public function store(ChangeMobileRequest $request, RequestMobileChange $requestMobileChange): RedirectResponse
    {
        $mobile = $request->mobile();

        try {
            $requestMobileChange->handle($request->user(), $mobile, $request->ip());
        } catch (MobileChangeRejected|MobileNumberTaken|OtpResendTooSoon|OtpRequestLimitReached $exception) {
            throw ValidationException::withMessages([
                'mobile' => __($exception->getMessage(), $exception->replacements()),
            ]);
        }

        $request->session()->put(self::PENDING_MOBILE, $mobile->e164());

        return to_route('mobile.change.verify');
    }

    /**
     * Show the page that asks for the passcode sent to the new number.
     */
    public function show(Request $request, GetOtpResendWait $resendWait): Response|RedirectResponse
    {
        $mobile = $this->pendingMobile($request);

        if ($mobile === null) {
            return to_route('profile.edit');
        }

        return Inertia::render('settings/verify-mobile', [
            'mobile' => $mobile->e164(),
            'codeLength' => config()->integer('otp.length'),
            'resendAvailableIn' => $resendWait->handle($mobile, OtpPurpose::ChangeMobile),
        ]);
    }

    /**
     * Send another passcode to the pending number. A refusal (too soon, too
     * many, number taken meanwhile) comes back as an error toast.
     */
    public function resend(Request $request, RequestMobileChange $requestMobileChange): RedirectResponse
    {
        $mobile = $this->pendingMobile($request);

        if ($mobile === null) {
            return to_route('profile.edit');
        }

        $requestMobileChange->handle($request->user(), $mobile, $request->ip());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('A new code has been sent.')]);

        return to_route('mobile.change.verify');
    }

    /**
     * Check the passcode and move the account to the new number.
     */
    public function update(VerifyMobileChangeRequest $request, ConfirmMobileChange $confirmMobileChange): RedirectResponse
    {
        $mobile = $this->pendingMobile($request);

        if ($mobile === null) {
            return to_route('profile.edit');
        }

        try {
            $confirmMobileChange->handle($request->user(), $mobile, $request->string('code')->toString());
        } catch (InvalidOtp|OtpExpired|OtpAttemptsExceeded|MobileNumberTaken $exception) {
            throw ValidationException::withMessages([
                'code' => __($exception->getMessage(), $exception->replacements()),
            ]);
        }

        $request->session()->forget(self::PENDING_MOBILE);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Mobile number updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Cancel a pending change; the account keeps its number.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget(self::PENDING_MOBILE);

        return to_route('profile.edit');
    }

    private function pendingMobile(Request $request): ?MobileNumber
    {
        $pending = $request->session()->get(self::PENDING_MOBILE);

        return is_string($pending)
            ? MobileNumber::tryParse($pending, config()->string('lms.phone_region'))
            : null;
    }
}
