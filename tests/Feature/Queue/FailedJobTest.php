<?php

declare(strict_types=1);

/*
 * Failed jobs (OPS-07; openspec: background-jobs, "Failed jobs are kept,
 * logged and pruned").
 */

use App\Actions\Otp\IssueOtp;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\OtpPurpose;
use App\Jobs\Otp\SendOtpSms;
use App\Support\Sms\SmsSender;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\Support\Jobs\FailingJob;

/**
 * Collects the `queue.job_failed` entries.
 *
 * @return ArrayObject<int, MessageLogged>
 */
function failedJobEntries(): ArrayObject
{
    $entries = new ArrayObject;

    Log::listen(function (MessageLogged $event) use ($entries) {
        if ($event->message === 'queue.job_failed') {
            $entries[] = $event;
        }
    });

    return $entries;
}

function workOnce(string $queue): void
{
    Artisan::call('queue:work', ['--queue' => $queue, '--once' => true, '--sleep' => 0]);
}

beforeEach(fn () => config(['queue.default' => 'database']));

it('writes one error entry when a job fails for good', function () {
    $entries = failedJobEntries();
    FailingJob::dispatch('Nasrin Akter');
    $uuid = json_decode((string) DB::table('jobs')->value('payload'), true)['uuid'];

    workOnce('default');
    workOnce('default');

    expect($entries)->toHaveCount(1)
        ->and(DB::table('failed_jobs')->count())->toBe(1);

    $entry = $entries[0];

    expect($entry->level)->toBe('error')
        ->and($entry->context)->toBe([
            'job' => FailingJob::class,
            'queue' => 'default',
            'connection' => 'database',
            'uuid' => $uuid,
            'organization_id' => null,
            'attempts' => 2,
            'exception' => RuntimeException::class,
        ]);
});

it('writes nothing while the job still has tries left', function () {
    $entries = failedJobEntries();
    FailingJob::dispatch('Nasrin Akter');

    workOnce('default');

    expect($entries)->toHaveCount(0)
        ->and(DB::table('jobs')->count())->toBe(1)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});

it('keeps the passcode and the mobile number out of the entry', function () {
    $entries = failedJobEntries();
    $sender = new class implements SmsSender
    {
        /** @var list<string> */
        public array $messages = [];

        public function send(string $mobileE164, string $message): void
        {
            $this->messages[] = $message;

            throw new RuntimeException("Provider rejected {$mobileE164}: {$message}");
        }
    };
    $this->app->instance(SmsSender::class, $sender);

    app(IssueOtp::class)->handle(MobileNumber::parse('01712345678', 'BD'), OtpPurpose::ResetPassword);

    foreach (range(1, 3) as $ignored) {
        workOnce('notifications');
        $this->travel(60)->seconds();
    }

    preg_match('/\b(\d{6})\b/', $sender->messages[0], $matches);

    expect($entries)->toHaveCount(1);

    $logged = json_encode($entries[0]->context);

    expect($entries[0]->context['job'])->toBe(SendOtpSms::class)
        ->and($logged)->not->toContain($matches[1])
        ->not->toContain('1712345678');
});

it('prunes failed jobs after thirty days', function () {
    foreach (['old' => 31, 'recent' => 29] as $label => $days) {
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => $label]),
            'exception' => 'RuntimeException: failed',
            'failed_at' => now()->subDays($days),
        ]);
    }

    Artisan::call('queue:prune-failed', ['--hours' => 720]);

    expect(DB::table('failed_jobs')->pluck('payload')->map(fn ($payload) => json_decode((string) $payload, true)['displayName'])->all())
        ->toBe(['recent']);
});
