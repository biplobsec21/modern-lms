<?php

declare(strict_types=1);

use App\Actions\Otp\IssueOtp;
use App\Actions\Otp\VerifyOtp;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\InvalidOtp;
use App\Domain\Otp\OtpExpired;
use App\Domain\Otp\OtpPurpose;
use App\Models\OtpChallenge;
use App\Support\Demo\DemoMode;
use App\Support\Sms\SmsSender;
use Tests\Support\RecordingSmsSender;

beforeEach(function () {
    $this->sms = new RecordingSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
    $this->mobile = MobileNumber::parse('01712345678', 'BD');
});

function turnDemoModeOn(): void
{
    config(['demo.enabled' => true, 'demo.otp' => '246810', 'demo.password' => 'demo-password']);
}

it('is off when the environment has no demo switch', function () {
    expect(config('demo.enabled'))->toBeFalse()
        ->and(config('demo.password'))->toBeNull()
        ->and(config('demo.otp'))->toBeNull()
        ->and(app(DemoMode::class)->enabled())->toBeFalse()
        ->and(app(DemoMode::class)->otp())->toBeNull();
});

it('accepts no demo passcode while demo mode is off, even if one is configured', function () {
    config(['demo.enabled' => false, 'demo.otp' => '246810']);

    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    if ($this->sms->lastCodeFor($this->mobile->e164()) === '246810') {
        $this->markTestSkipped('The issued code happens to equal the demo passcode.');
    }

    expect(app(DemoMode::class)->otp())->toBeNull()
        ->and(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, '246810'))
        ->toThrow(InvalidOtp::class);

    expect($challenge->refresh()->attempts)->toBe(1);
});

it('accepts the demo passcode in a non-production environment with demo mode on', function (string $environment) {
    turnDemoModeOn();
    $this->app->detectEnvironment(fn () => $environment);

    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    $verified = app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, '246810');

    expect($verified->id)->toBe($challenge->id)
        ->and($verified->consumed_at)->not->toBeNull()
        ->and($verified->attempts)->toBe(0);

    // Single use applies to the demo passcode too.
    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, '246810'))
        ->toThrow(InvalidOtp::class);
})->with(['local', 'testing', 'staging']);

it('still accepts the issued passcode with demo mode on', function () {
    turnDemoModeOn();

    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    $verified = app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $this->sms->lastCodeFor($this->mobile->e164()));

    expect($verified->id)->toBe($challenge->id)
        ->and($verified->consumed_at)->not->toBeNull();
});

it('needs a pending, unexpired passcode for the demo passcode to work', function () {
    turnDemoModeOn();

    // Nothing was issued.
    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, '246810'))
        ->toThrow(InvalidOtp::class);

    // Issued for another purpose.
    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ChangeMobile);

    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, '246810'))
        ->toThrow(InvalidOtp::class);

    // Issued, but expired.
    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $this->travel(300)->seconds();

    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, '246810'))
        ->toThrow(OtpExpired::class);
});

it('never accepts the demo passcode in production, whatever the configuration', function () {
    turnDemoModeOn();

    $challenge = app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);
    $code = $this->sms->lastCodeFor($this->mobile->e164());

    if ($code === '246810') {
        $this->markTestSkipped('The issued code happens to equal the demo passcode.');
    }

    $this->app->detectEnvironment(fn () => 'production');

    expect(app(DemoMode::class)->enabled())->toBeFalse()
        ->and(app(DemoMode::class)->otp())->toBeNull()
        ->and(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, '246810'))
        ->toThrow(InvalidOtp::class);

    expect($challenge->refresh()->consumed_at)->toBeNull()
        ->and($challenge->attempts)->toBe(1);

    // The issued passcode is unaffected.
    expect(app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, $code)->id)->toBe($challenge->id);
});

it('rejects the demo passcode in production even if the demo-mode helper were to allow it', function () {
    turnDemoModeOn();

    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    if ($this->sms->lastCodeFor($this->mobile->e164()) === '246810') {
        $this->markTestSkipped('The issued code happens to equal the demo passcode.');
    }

    // A helper that wrongly believes it is in a local environment.
    $local = Mockery::mock($this->app)->makePartial();
    $local->shouldReceive('environment')->andReturnUsing(fn (...$names) => $names === [] ? 'local' : in_array('local', $names, true));
    $this->app->instance(DemoMode::class, new DemoMode(config(), $local));

    expect(app(DemoMode::class)->otp())->toBe('246810');

    $this->app->detectEnvironment(fn () => 'production');

    expect(fn () => app(VerifyOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword, '246810'))
        ->toThrow(InvalidOtp::class);
});

it('recognises demo numbers by the reserved block and by persona', function () {
    config(['demo.personas' => [
        'learner' => ['mobile' => '01900000007', 'role' => 'learner'],
        'teacher' => ['mobile' => '+8801900000008'],
    ]]);

    $demo = app(DemoMode::class);

    expect($demo->isDemoMobile(MobileNumber::parse('01300000001', 'BD')->e164()))->toBeTrue()
        ->and($demo->isDemoMobile('+8801300099999'))->toBeTrue()
        ->and($demo->isDemoMobile('+8801900000007'))->toBeTrue()
        ->and($demo->isDemoMobile('+8801900000008'))->toBeTrue()
        ->and($demo->isDemoMobile('+8801301000001'))->toBeFalse()
        ->and($demo->isDemoMobile('+8801712345678'))->toBeFalse();
});

it('treats no number as a demo number in production, so real subscribers are messaged', function () {
    config(['demo.personas' => ['learner' => ['mobile' => '01900000007']]]);
    $this->app->detectEnvironment(fn () => 'production');

    $reserved = MobileNumber::parse('01300000001', 'BD');
    $persona = MobileNumber::parse('01900000007', 'BD');

    expect(app(DemoMode::class)->isDemoMobile($reserved->e164()))->toBeFalse()
        ->and(app(DemoMode::class)->isDemoMobile($persona->e164()))->toBeFalse();

    app(IssueOtp::class)->handle($reserved, OtpPurpose::ResetPassword);
    app(IssueOtp::class)->handle($persona, OtpPurpose::ChangeMobile);

    expect(array_column($this->sms->sent, 'mobile'))->toBe(['+8801300000001', '+8801900000007']);
});

it('never hands a message for a demo number to an external sender', function (bool $demoModeOn) {
    config(['demo.enabled' => $demoModeOn, 'demo.otp' => '246810']);
    config(['demo.personas' => ['learner' => ['mobile' => '01900000007']]]);

    $reserved = MobileNumber::parse('01300000001', 'BD');
    $persona = MobileNumber::parse('01900000007', 'BD');

    $first = app(IssueOtp::class)->handle($reserved, OtpPurpose::ResetPassword);
    $second = app(IssueOtp::class)->handle($persona, OtpPurpose::ChangeMobile);

    expect($this->sms->sent)->toBeEmpty()
        ->and(OtpChallenge::query()->active()->count())->toBe(2)
        ->and($first->mobile)->toBe('+8801300000001')
        ->and($second->mobile)->toBe('+8801900000007');

    // Ordinary numbers are still messaged.
    app(IssueOtp::class)->handle($this->mobile, OtpPurpose::ResetPassword);

    expect($this->sms->sent)->toHaveCount(1)
        ->and($this->sms->sent[0]['mobile'])->toBe('+8801712345678');

    if ($demoModeOn) {
        expect(app(VerifyOtp::class)->handle($reserved, OtpPurpose::ResetPassword, '246810')->id)->toBe($first->id);
    }
})->with(['demo mode on' => [true], 'demo mode off' => [false]]);
