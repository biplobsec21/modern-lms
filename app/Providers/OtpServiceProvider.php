<?php

namespace App\Providers;

use App\Domain\Otp\OtpRules;
use App\Support\Demo\AssertDemoModeIsSafe;
use App\Support\Otp\OtpCodeHasher;
use App\Support\Sms\LogSmsSender;
use App\Support\Sms\NullSmsSender;
use App\Support\Sms\SmsSender;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;

class OtpServiceProvider extends ServiceProvider
{
    /**
     * Register the one-time passcode and SMS services.
     */
    public function register(): void
    {
        $this->app->bind(OtpRules::class, fn (): OtpRules => new OtpRules(
            codeLength: config()->integer('otp.length'),
            expiresInSeconds: config()->integer('otp.expires_in_seconds'),
            maxAttempts: config()->integer('otp.max_attempts'),
            resendAfterSeconds: config()->integer('otp.resend_after_seconds'),
        ));

        $this->app->bind(OtpCodeHasher::class, fn (): OtpCodeHasher => new OtpCodeHasher(config()->string('app.key')));

        $this->app->bind(SmsSender::class, function (): SmsSender {
            // SMS_DRIVER=null in an env file reaches the configuration as PHP null.
            $driver = config('otp.sms_driver') ?? 'null';

            return match ($driver) {
                'log' => new LogSmsSender($this->app->make(LoggerInterface::class), $this->app->environment()),
                'null' => new NullSmsSender,
                default => throw new InvalidArgumentException(sprintf(
                    'Unsupported SMS driver [%s].',
                    is_string($driver) ? $driver : get_debug_type($driver),
                )),
            };
        });
    }

    /**
     * Refuse to start in production when any demo setting is present.
     */
    public function boot(): void
    {
        (new AssertDemoModeIsSafe)(
            $this->app->environment(),
            config('demo.enabled'),
            config('demo.password'),
            config('demo.otp'),
        );
    }
}
