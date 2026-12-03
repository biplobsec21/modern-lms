<?php

declare(strict_types=1);

use App\Actions\Otp\IssueOtp;
use App\Actions\Otp\VerifyOtp;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\InvalidOtp;
use App\Domain\Otp\OtpAttemptsExceeded;
use App\Domain\Otp\OtpExpired;
use App\Domain\Otp\OtpPurpose;
use App\Models\OtpChallenge;
use App\Support\Sms\SmsSender;
use Tests\Support\RecordingSmsSender;

beforeEach(function () {
    $this->sms = new RecordingSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
    $this->mobile = MobileNumber::parse('01712345678', 'BD');
});

/**
 * A code that is certainly not the issued one.
 */
function wrongCode(string $code): string
{
    return str_pad((string) (((int) $code + 1) % 1_000_000), 6, '0', STR_PAD_LEFT);
}

it('accepts the correct code before expiry and consumes it', function () {
    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $code = $this->sms->lastCodeFor($this->mobile->e164());

    $this->travel(299)->seconds();

    $verified = app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, " {$code} ");

    expect($verified->id)->toBe($challenge->id)
        ->and($verified->consumed_at)->not->toBeNull()
        ->and($challenge->refresh()->consumed_at)->not->toBeNull()
        ->and($challenge->attempts)->toBe(0);
});

it('rejects the correct code after expiry and offers a new one', function () {
    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $code = $this->sms->lastCodeFor($this->mobile->e164());

    $this->travel(300)->seconds();

    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $code))
        ->toThrow(OtpExpired::class, 'The code has expired. Request a new code.');

    expect($challenge->refresh()->consumed_at)->toBeNull();

    // A new code can be requested straight away (the resend wait has long passed) and works.
    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    $verified = app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $this->sms->lastCodeFor($this->mobile->e164()));

    expect($verified->consumed_at)->not->toBeNull();
});

it('rejects a code that already succeeded', function () {
    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $code = $this->sms->lastCodeFor($this->mobile->e164());

    app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $code);

    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $code))
        ->toThrow(InvalidOtp::class);
});

it('rejects a code issued for another purpose', function () {
    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ChangeMobile);
    $code = $this->sms->lastCodeFor($this->mobile->e164());

    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $code))
        ->toThrow(InvalidOtp::class);

    // Even with a password-reset passcode pending, the other purpose's code does not pass.
    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $resetCode = $this->sms->lastCodeFor($this->mobile->e164());

    if ($resetCode !== $code) {
        expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $code))
            ->toThrow(InvalidOtp::class);
    }

    // It is still good for the purpose it was issued for.
    expect($challenge->refresh()->consumed_at)->toBeNull()
        ->and(app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ChangeMobile, $code)->id)->toBe($challenge->id);
});

it('rejects a code issued for another mobile number', function () {
    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $code = $this->sms->lastCodeFor($this->mobile->e164());

    expect(fn () => app(VerifyOtp::class)->handle(MobileNumber::parse('01812345678', 'BD'), OtpPurpose::ResetPassword, $code))
        ->toThrow(InvalidOtp::class);
});

it('rejects a code that was replaced by a newer one', function () {
    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $oldCode = $this->sms->lastCodeFor($this->mobile->e164());

    $this->travel(61)->seconds();

    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $newCode = $this->sms->lastCodeFor($this->mobile->e164());

    if ($oldCode !== $newCode) {
        expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $oldCode))
            ->toThrow(InvalidOtp::class);
    }

    expect(app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $newCode)->consumed_at)->not->toBeNull();
});

it('counts a wrong code and still accepts the right one afterwards', function () {
    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $code = $this->sms->lastCodeFor($this->mobile->e164());

    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, wrongCode($code)))
        ->toThrow(InvalidOtp::class, 'The code is incorrect or no longer valid.');

    expect($challenge->refresh()->attempts)->toBe(1)
        ->and($challenge->invalidated_at)->toBeNull();

    app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $code);

    expect($challenge->refresh()->consumed_at)->not->toBeNull();
});

it('invalidates the passcode after too many wrong codes so a new one must be requested', function () {
    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $code = $this->sms->lastCodeFor($this->mobile->e164());

    foreach (range(1, 4) as $ignored) {
        expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, wrongCode($code)))
            ->toThrow(InvalidOtp::class);
    }

    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, wrongCode($code)))
        ->toThrow(OtpAttemptsExceeded::class, 'Too many incorrect codes. Request a new code.');

    expect($challenge->refresh()->attempts)->toBe(5)
        ->and($challenge->invalidated_at)->not->toBeNull();

    // The right code no longer works.
    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $code))
        ->toThrow(InvalidOtp::class);

    expect($challenge->refresh()->consumed_at)->toBeNull();

    // A new passcode works.
    $this->travel(61)->seconds();
    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    expect(app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $this->sms->lastCodeFor($this->mobile->e164()))->id)
        ->not->toBe($challenge->id);
});

it('honours a configured attempt limit', function () {
    config(['otp.max_attempts' => 2]);

    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $code = $this->sms->lastCodeFor($this->mobile->e164());

    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, wrongCode($code)))
        ->toThrow(InvalidOtp::class)
        ->and(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, wrongCode($code)))
        ->toThrow(OtpAttemptsExceeded::class);

    expect($challenge->refresh()->invalidated_at)->not->toBeNull();
});

it('rejects any code when no passcode was issued', function () {
    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, '123456'))
        ->toThrow(InvalidOtp::class);

    expect(OtpChallenge::count())->toBe(0);
});
