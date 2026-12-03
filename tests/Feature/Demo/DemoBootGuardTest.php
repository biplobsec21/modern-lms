<?php

declare(strict_types=1);

use App\Providers\OtpServiceProvider;
use App\Support\Demo\AssertDemoModeIsSafe;
use Illuminate\Support\Facades\Process;

it('refuses production with any demo setting present', function (mixed $enabled, mixed $password, mixed $otp, string $named) {
    expect(fn () => (new AssertDemoModeIsSafe)('production', $enabled, $password, $otp))
        ->toThrow(RuntimeException::class, $named);
})->with([
    'demo mode on' => [true, null, null, 'DEMO_MODE'],
    'demo mode as text' => ['true', null, null, 'DEMO_MODE'],
    'demo mode as 1' => ['1', null, null, 'DEMO_MODE'],
    'demo password only' => [false, 'secret', null, 'DEMO_USER_PASSWORD'],
    'demo passcode only' => [false, null, '123456', 'DEMO_OTP'],
    'numeric demo passcode' => [false, null, 123456, 'DEMO_OTP'],
    'everything' => [true, 'secret', '123456', 'DEMO_MODE, DEMO_USER_PASSWORD, DEMO_OTP'],
]);

it('does not put the demo secrets in the error', function () {
    try {
        (new AssertDemoModeIsSafe)('production', true, 'very-secret-password', '135790');
        $this->fail('The guard did not throw.');
    } catch (RuntimeException $exception) {
        expect((string) $exception)->not->toContain('very-secret-password')->not->toContain('135790')
            ->and($exception->getMessage())->toStartWith('Demo mode must not be configured in production.');
    }
});

it('allows production without demo settings', function (mixed $enabled, mixed $password, mixed $otp) {
    (new AssertDemoModeIsSafe)('production', $enabled, $password, $otp);

    expect(true)->toBeTrue();
})->with([
    'absent' => [false, null, null],
    'empty values' => [false, '', ''],
    'blank values' => ['', ' ', ' '],
    'explicitly off' => ['false', null, null],
    'zero' => ['0', null, null],
]);

it('allows demo settings outside production', function (string $environment) {
    (new AssertDemoModeIsSafe)($environment, true, 'secret', '123456');

    expect(true)->toBeTrue();
})->with(['local', 'testing', 'staging']);

it('runs the guard when the application boots', function (array $settings) {
    config(['demo.enabled' => false, 'demo.password' => null, 'demo.otp' => null]);
    config($settings);

    $provider = new OtpServiceProvider($this->app);

    // Not production: boots.
    $provider->boot();

    $this->app->detectEnvironment(fn () => 'production');

    expect(fn () => $provider->boot())->toThrow(RuntimeException::class, 'Demo mode must not be configured in production.');
})->with([
    'demo mode' => [['demo.enabled' => true]],
    'demo password' => [['demo.password' => 'secret']],
    'demo passcode' => [['demo.otp' => '123456']],
]);

it('boots in production without demo settings', function () {
    config(['demo.enabled' => false, 'demo.password' => null, 'demo.otp' => null]);
    $this->app->detectEnvironment(fn () => 'production');

    (new OtpServiceProvider($this->app))->boot();

    expect(true)->toBeTrue();
});

it('fails to start a real production process with a demo setting and starts without one', function () {
    $run = fn (array $environment) => Process::path(base_path())
        ->env(['APP_ENV' => 'production', 'FILE_SCANNER' => 'clamav', 'QUEUE_CONNECTION' => 'redis', 'DEMO_MODE' => '', 'DEMO_USER_PASSWORD' => '', 'DEMO_OTP' => '', ...$environment])
        ->run([PHP_BINARY, 'artisan', 'env']);

    $unsafe = $run(['DEMO_OTP' => '123456']);

    expect($unsafe->successful())->toBeFalse()
        ->and($unsafe->output().$unsafe->errorOutput())->toContain('Demo mode must not be configured in production');

    $safe = $run([]);

    expect($safe->successful())->toBeTrue()
        ->and($safe->output())->toContain('production');
});
