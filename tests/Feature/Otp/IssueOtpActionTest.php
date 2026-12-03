<?php

declare(strict_types=1);

use App\Actions\Otp\IssueOtp;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\OtpPurpose;
use App\Domain\Otp\OtpRequestLimitReached;
use App\Domain\Otp\OtpResendTooSoon;
use App\Jobs\Otp\SendOtpSms;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Support\Sms\SmsSender;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Tests\Support\RecordingSmsSender;

beforeEach(function () {
    $this->sms = new RecordingSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
    $this->mobile = MobileNumber::parse('01712345678', 'BD');
});

it('hands a message with the code to the channel and stores no readable code', function () {
    $user = User::factory()->create();

    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $user, '203.0.113.7');

    expect($this->sms->sent)->toHaveCount(1)
        ->and($this->sms->sent[0]['mobile'])->toBe('+8801712345678');

    $code = $this->sms->lastCodeFor('+8801712345678');

    expect($code)->toMatch('/^\d{6}$/')
        ->and($challenge->mobile)->toBe('+8801712345678')
        ->and($challenge->purpose)->toBe(OtpPurpose::ResetPassword)
        ->and($challenge->user_id)->toBe($user->id)
        ->and($challenge->ip_address)->toBe('203.0.113.7')
        ->and($challenge->attempts)->toBe(0)
        ->and($challenge->consumed_at)->toBeNull()
        ->and($challenge->expires_at->equalTo(now()->addSeconds(300)->startOfSecond()))->toBeTrue();

    $row = (array) DB::table('otp_challenges')->where('id', $challenge->id)->first();

    expect($row['code_hash'])->toMatch('/^[0-9a-f]{64}$/');

    foreach ($row as $value) {
        expect((string) $value)->not->toContain($code);
    }

    expect($challenge->toArray())->not->toHaveKey('code_hash');
});

it('issues a passcode for a number that has no account', function () {
    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ChangeMobile);

    expect($challenge->user_id)->toBeNull()
        ->and($challenge->ip_address)->toBeNull()
        ->and($this->sms->sent)->toHaveCount(1);
});

it('queues the message, encrypted, and sends it only after the transaction commits', function () {
    expect(SendOtpSms::class)->toImplement(ShouldQueue::class)
        ->and(SendOtpSms::class)->toImplement(ShouldBeEncrypted::class);

    DB::transaction(function () {
        app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

        expect($this->sms->sent)->toBeEmpty();
    });

    expect($this->sms->sent)->toHaveCount(1);
});

it('sends nothing when the surrounding transaction rolls back', function () {
    try {
        DB::transaction(function () {
            app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

            throw new RuntimeException('later step failed');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect($this->sms->sent)->toBeEmpty()
        ->and(OtpChallenge::count())->toBe(0);
});

it('refuses a resend before the waiting time and says how long to wait', function () {
    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    $this->travel(20)->seconds();

    try {
        app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
        $this->fail('A resend was allowed too soon.');
    } catch (OtpResendTooSoon $exception) {
        expect($exception->retryAfterSeconds())->toBe(40)
            ->and(__($exception->getMessage(), $exception->replacements()))
            ->toBe('Please wait 40 seconds before requesting another code.');
    }

    expect(OtpChallenge::count())->toBe(1)
        ->and($this->sms->sent)->toHaveCount(1);
});

it('replaces the previous passcode when a resend is allowed', function () {
    $first = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    $this->travel(60)->seconds();

    $second = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    expect($first->refresh()->invalidated_at)->not->toBeNull()
        ->and($second->invalidated_at)->toBeNull()
        ->and(OtpChallenge::query()->active()->count())->toBe(1)
        ->and($this->sms->sent)->toHaveCount(2);
});

it('keeps the resend wait and the active passcode separate per purpose', function () {
    $reset = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $change = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ChangeMobile);

    expect($reset->refresh()->invalidated_at)->toBeNull()
        ->and($change->invalidated_at)->toBeNull();
});

it('refuses further requests for one mobile number once the limit in the window is reached', function () {
    config(['otp.limits.per_mobile.max_requests' => 3, 'otp.limits.per_mobile.window_seconds' => 900]);

    foreach (range(1, 3) as $ignored) {
        app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
        $this->travel(61)->seconds();
    }

    try {
        app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
        $this->fail('The request limit was not enforced.');
    } catch (OtpRequestLimitReached $exception) {
        expect($exception->retryAfterSeconds())->toBeGreaterThan(0)->toBeLessThanOrEqual(900);
    }

    // The limit is per number, whatever the purpose; other numbers are unaffected.
    expect(fn () => app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ChangeMobile))
        ->toThrow(OtpRequestLimitReached::class);

    app(IssueOtp::class)->handle(MobileNumber::parse('01812345678', 'BD'), OtpPurpose::ResetPassword);

    expect(OtpChallenge::count())->toBe(4)
        ->and($this->sms->sent)->toHaveCount(4);

    // Once the window has passed the number can request again.
    $this->travel(900)->seconds();

    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    expect(OtpChallenge::count())->toBe(5);
});

it('refuses further requests from one address once the limit in the window is reached', function () {
    config(['otp.limits.per_ip.max_requests' => 2]);

    app(IssueOtp::class)->handle(MobileNumber::parse('01711111111', 'BD'), OtpPurpose::ResetPassword, null, '203.0.113.7');
    app(IssueOtp::class)->handle(MobileNumber::parse('01722222222', 'BD'), OtpPurpose::ResetPassword, null, '203.0.113.7');

    expect(fn () => app(IssueOtp::class)->handle(MobileNumber::parse('01733333333', 'BD'), OtpPurpose::ResetPassword, null, '203.0.113.7'))
        ->toThrow(OtpRequestLimitReached::class);

    app(IssueOtp::class)->handle(MobileNumber::parse('01733333333', 'BD'), OtpPurpose::ResetPassword, null, '198.51.100.9');

    expect(OtpChallenge::count())->toBe(3);
});

it('does not count refused resends towards the request limit', function () {
    config(['otp.limits.per_mobile.max_requests' => 2]);

    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    foreach (range(1, 5) as $ignored) {
        expect(fn () => app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword))
            ->toThrow(OtpResendTooSoon::class);
    }

    $this->travel(61)->seconds();

    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    expect(OtpChallenge::count())->toBe(2);
});
