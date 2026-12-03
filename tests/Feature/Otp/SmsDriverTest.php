<?php

declare(strict_types=1);

use App\Actions\Otp\IssueOtp;
use App\Actions\Otp\VerifyOtp;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\OtpPurpose;
use App\Support\Sms\LogSmsSender;
use App\Support\Sms\NullSmsSender;
use App\Support\Sms\SmsSender;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;

it('selects the SMS driver from configuration', function (string $driver, string $class) {
    config(['otp.sms_driver' => $driver]);

    expect(app(SmsSender::class))->toBeInstanceOf($class);
})->with([
    ['log', LogSmsSender::class],
    ['null', NullSmsSender::class],
]);

it('uses the log driver by default', function () {
    expect(config('otp.sms_driver'))->toBe('log');
});

it('reads SMS_DRIVER=null from the environment as the null driver', function () {
    // Laravel turns the bare word null in an env file into PHP null.
    $original = [$_ENV['SMS_DRIVER'] ?? null, $_SERVER['SMS_DRIVER'] ?? null];
    $_ENV['SMS_DRIVER'] = $_SERVER['SMS_DRIVER'] = 'null';

    try {
        $config = require config_path('otp.php');
    } finally {
        [$env, $server] = $original;

        if ($env === null) {
            unset($_ENV['SMS_DRIVER']);
        } else {
            $_ENV['SMS_DRIVER'] = $env;
        }

        if ($server === null) {
            unset($_SERVER['SMS_DRIVER']);
        } else {
            $_SERVER['SMS_DRIVER'] = $server;
        }
    }

    expect($config['sms_driver'])->toBeNull();

    config(['otp.sms_driver' => $config['sms_driver']]);

    expect(app(SmsSender::class))->toBeInstanceOf(NullSmsSender::class);
});

it('rejects an unknown SMS driver', function () {
    config(['otp.sms_driver' => 'carrier-pigeon']);

    expect(fn () => app(SmsSender::class))->toThrow(InvalidArgumentException::class, 'Unsupported SMS driver [carrier-pigeon].');
});

it('writes the code to the application log with the log driver', function () {
    config(['otp.sms_driver' => 'log']);

    $logged = [];
    Log::listen(function (MessageLogged $event) use (&$logged) {
        $logged[] = $event->message;
    });

    $challenge = app(IssueOtp::class)->handle(MobileNumber::parse('01712345678', 'BD'), OtpPurpose::ResetPassword);

    expect($logged)->toHaveCount(1)
        ->and($logged[0])->toStartWith('SMS to +8801712345678: ')
        ->and(preg_match('/\b(\d{6})\b/', $logged[0], $matches))->toBe(1);

    // The logged code is the issued one.
    expect(app(VerifyOtp::class)->handle(MobileNumber::parse('01712345678', 'BD'), OtpPurpose::ResetPassword, $matches[1])->id)
        ->toBe($challenge->id);
});

it('sends and logs nothing with the null driver', function () {
    config(['otp.sms_driver' => 'null']);

    $logged = [];
    Log::listen(function (MessageLogged $event) use (&$logged) {
        $logged[] = $event->message;
    });

    $challenge = app(IssueOtp::class)->handle(MobileNumber::parse('01712345678', 'BD'), OtpPurpose::ResetPassword);

    expect($challenge->exists)->toBeTrue()
        ->and($logged)->toBeEmpty();
});

it('refuses to log messages in production', function () {
    $logged = [];
    Log::listen(function (MessageLogged $event) use (&$logged) {
        $logged[] = $event->message;
    });

    $sender = new LogSmsSender(app(LoggerInterface::class), 'production');

    try {
        $sender->send('+8801712345678', 'Your LMS verification code is 482913.');
        $this->fail('The log driver ran in production.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toContain('must not be used in production')
            ->not->toContain('482913');
    }

    expect($logged)->toBeEmpty();
});

it('builds a log driver that refuses to run when the application is in production', function () {
    config(['otp.sms_driver' => 'log']);
    $this->app->detectEnvironment(fn () => 'production');

    expect(fn () => app(SmsSender::class)->send('+8801712345678', 'hello'))->toThrow(RuntimeException::class);
});
