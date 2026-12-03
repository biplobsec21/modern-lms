<?php

declare(strict_types=1);

use App\Actions\Otp\IssueOtp;
use App\Actions\Otp\VerifyOtp;
use App\Domain\DomainException;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\OtpPurpose;
use App\Jobs\Otp\SendOtpSms;
use App\Support\Sms\SmsDeliveryFailed;
use App\Support\Sms\SmsSender;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Support\RecordingSmsSender;

/**
 * A provider whose error quotes the whole message, as a careless HTTP client might.
 */
function leakySmsSender(): SmsSender
{
    return new class implements SmsSender
    {
        /** @var list<string> */
        public array $messages = [];

        public function send(string $mobileE164, string $message): void
        {
            $this->messages[] = $message;

            throw new RuntimeException("Provider rejected request: to={$mobileE164} body={$message}");
        }
    };
}

/**
 * Everything written to the log from now on, flattened to text.
 */
function captureLogs(): ArrayObject
{
    $logged = new ArrayObject;

    Log::listen(function (MessageLogged $event) use ($logged) {
        $context = array_map(
            fn (mixed $value) => $value instanceof Throwable ? (string) $value : $value,
            $event->context,
        );

        $logged[] = $event->message.' '.json_encode($context);
    });

    return $logged;
}

function flattenThrowable(Throwable $exception): string
{
    $text = '';

    for ($e = $exception; $e !== null; $e = $e->getPrevious()) {
        $text .= (string) $e.' '.json_encode(method_exists($e, 'context') ? $e->context() : []);
    }

    return $text;
}

it('writes no code to the log while issuing and verifying through a real provider', function () {
    $sms = new RecordingSmsSender;
    $this->app->instance(SmsSender::class, $sms);
    $logged = captureLogs();
    $mobile = MobileNumber::parse('01712345678', 'BD');

    app(IssueOtp::class)->handle($mobile, OtpPurpose::ResetPassword, null, '203.0.113.7');
    $code = $sms->lastCodeFor($mobile->e164());
    $wrong = str_pad((string) (((int) $code + 1) % 1_000_000), 6, '0', STR_PAD_LEFT);

    try {
        app(VerifyOtp::class)->handle($mobile, OtpPurpose::ResetPassword, $wrong);
    } catch (DomainException $exception) {
        expect(flattenThrowable($exception))->not->toContain($code)->not->toContain($wrong);
    }

    app(VerifyOtp::class)->handle($mobile, OtpPurpose::ResetPassword, $code);

    foreach ($logged as $line) {
        expect($line)->not->toContain($code);
    }
});

it('reports a delivery failure by challenge without the code', function () {
    $sender = leakySmsSender();
    $this->app->instance(SmsSender::class, $sender);
    $logged = captureLogs();
    $mobile = MobileNumber::parse('01712345678', 'BD');

    // The queue is synchronous here, so the failure surfaces from the action.
    try {
        app(IssueOtp::class)->handle($mobile, OtpPurpose::ResetPassword);
        $this->fail('The delivery failure was swallowed.');
    } catch (SmsDeliveryFailed $exception) {
        $challengeId = DB::table('otp_challenges')->value('id');
        preg_match('/\b(\d{6})\b/', $sender->messages[0], $matches);
        $code = $matches[1];

        expect($exception->getMessage())->toContain("#{$challengeId}")
            ->and($exception->getPrevious())->toBeNull()
            ->and(flattenThrowable($exception))->not->toContain($code);

        report($exception);
    }

    expect($logged)->not->toBeEmpty();

    foreach ($logged as $line) {
        expect($line)->not->toContain($code);
    }
});

it('keeps the code out of the queued payload and the failed-job record', function () {
    config(['queue.default' => 'database']);

    $sender = leakySmsSender();
    $this->app->instance(SmsSender::class, $sender);
    $logged = captureLogs();
    $mobile = MobileNumber::parse('01712345678', 'BD');

    $challenge = app(IssueOtp::class)->handle($mobile, OtpPurpose::ResetPassword);

    expect(DB::table('jobs')->count())->toBe(1)
        ->and($sender->messages)->toBeEmpty();

    $payload = (string) DB::table('jobs')->value('payload');

    // Run every attempt until the job is recorded as failed.
    foreach (range(1, 3) as $ignored) {
        Artisan::call('queue:work', ['--queue' => 'notifications', '--once' => true, '--sleep' => 0]);
        $this->travel(60)->seconds();
    }

    expect($sender->messages)->toHaveCount(3)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(1);

    preg_match('/\b(\d{6})\b/', $sender->messages[0], $matches);
    $code = $matches[1];

    $failed = (array) DB::table('failed_jobs')->first();

    expect($payload)->not->toContain($code)
        ->and($payload)->not->toContain('verification code')
        ->and((string) $failed['payload'])->not->toContain($code)
        ->and((string) $failed['exception'])->not->toContain($code)
        ->and((string) $failed['exception'])->toContain("passcode challenge #{$challenge->id}");

    foreach ($logged as $line) {
        expect($line)->not->toContain($code);
    }
});

it('does not deliver a passcode that can no longer be used', function () {
    config(['queue.default' => 'database']);

    $sms = new RecordingSmsSender;
    $this->app->instance(SmsSender::class, $sms);

    app(IssueOtp::class)->handle(MobileNumber::parse('01712345678', 'BD'), OtpPurpose::ResetPassword);

    $this->travel(301)->seconds();

    Artisan::call('queue:work', ['--queue' => 'notifications', '--once' => true, '--sleep' => 0]);

    expect($sms->sent)->toBeEmpty()
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});

it('never exposes the code through the job or the stored row', function () {
    $job = new SendOtpSms(7, '+8801712345678', 'Your LMS verification code is 482913.');

    expect(json_encode($job))->not->toContain('482913')
        ->and(get_object_vars($job))->not->toHaveKey('message');
});
