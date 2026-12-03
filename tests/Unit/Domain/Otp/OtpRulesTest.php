<?php

declare(strict_types=1);

use App\Domain\DomainException;
use App\Domain\Otp\InvalidOtp;
use App\Domain\Otp\OtpAttemptsExceeded;
use App\Domain\Otp\OtpCodeGenerator;
use App\Domain\Otp\OtpExpired;
use App\Domain\Otp\OtpPurpose;
use App\Domain\Otp\OtpRequestLimitReached;
use App\Domain\Otp\OtpResendTooSoon;
use App\Domain\Otp\OtpRules;

// Runs on the plain PHPUnit test case: these rules need no application boot.

function otpRules(): OtpRules
{
    return new OtpRules(codeLength: 6, expiresInSeconds: 300, maxAttempts: 5, resendAfterSeconds: 60);
}

it('expires a passcode at its expiry time, not before', function () {
    $issuedAt = new DateTimeImmutable('2026-12-03 10:00:00');
    $expiresAt = otpRules()->expiresAt($issuedAt);

    expect($expiresAt->format('Y-m-d H:i:s'))->toBe('2026-12-03 10:05:00')
        ->and(otpRules()->isExpired($expiresAt, $issuedAt->modify('+299 seconds')))->toBeFalse()
        ->and(otpRules()->isExpired($expiresAt, $issuedAt->modify('+300 seconds')))->toBeTrue()
        ->and(otpRules()->isExpired($expiresAt, $issuedAt->modify('+1 day')))->toBeTrue();
});

it('counts the wrong attempts that are left', function () {
    expect(otpRules()->attemptsLeft(0))->toBe(5)
        ->and(otpRules()->attemptsLeft(4))->toBe(1)
        ->and(otpRules()->attemptsLeft(5))->toBe(0)
        ->and(otpRules()->attemptsLeft(9))->toBe(0);
});

it('allows a resend only after the waiting time', function () {
    $sentAt = new DateTimeImmutable('2026-12-03 10:00:00');

    expect(otpRules()->resendAllowed($sentAt, $sentAt->modify('+20 seconds')))->toBeFalse()
        ->and(otpRules()->secondsUntilResend($sentAt, $sentAt->modify('+20 seconds')))->toBe(40)
        ->and(otpRules()->resendAllowed($sentAt, $sentAt->modify('+60 seconds')))->toBeTrue()
        ->and(otpRules()->secondsUntilResend($sentAt, $sentAt->modify('+5 minutes')))->toBe(0);
});

it('rejects nonsensical settings', function (int $length, int $expiry, int $attempts, int $resend) {
    expect(fn () => new OtpRules($length, $expiry, $attempts, $resend))->toThrow(InvalidArgumentException::class);
})->with([
    'code too short' => [3, 300, 5, 60],
    'code too long' => [11, 300, 5, 60],
    'no lifetime' => [6, 0, 5, 60],
    'no attempts' => [6, 300, 0, 60],
    'negative resend wait' => [6, 300, 5, -1],
]);

it('generates numeric codes of the requested length', function (int $length) {
    $generator = new OtpCodeGenerator;

    foreach (range(1, 50) as $ignored) {
        expect($generator->generate($length))->toMatch('/^\d{'.$length.'}$/');
    }
})->with([4, 6, 10]);

it('does not generate the same code every time', function () {
    $generator = new OtpCodeGenerator;
    $codes = array_map(fn () => $generator->generate(6), range(1, 20));

    expect(count(array_unique($codes)))->toBeGreaterThan(1);
});

it('names the purposes a passcode can be issued for', function () {
    expect(OtpPurpose::ResetPassword->value)->toBe('reset_password')
        ->and(OtpPurpose::ChangeMobile->value)->toBe('change_mobile');
});

it('reports each failure as a distinct domain exception with a user-facing message', function () {
    $exceptions = [
        InvalidOtp::incorrect(),
        OtpExpired::requestNewCode(),
        OtpAttemptsExceeded::requestNewCode(),
        OtpResendTooSoon::waitFor(42),
        OtpRequestLimitReached::waitFor(600),
    ];

    foreach ($exceptions as $exception) {
        expect($exception)->toBeInstanceOf(DomainException::class)
            ->and($exception->getMessage())->not->toBeEmpty();
    }

    expect(array_unique(array_map(fn (DomainException $e) => $e->getMessage(), $exceptions)))->toHaveCount(5);
});

it('carries the seconds to wait', function () {
    expect(OtpResendTooSoon::waitFor(42)->retryAfterSeconds())->toBe(42)
        ->and(OtpResendTooSoon::waitFor(42)->replacements())->toBe(['seconds' => 42])
        ->and(OtpRequestLimitReached::waitFor(600)->retryAfterSeconds())->toBe(600)
        ->and(OtpResendTooSoon::waitFor(0)->retryAfterSeconds())->toBe(1);
});
