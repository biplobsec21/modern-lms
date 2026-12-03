<?php

declare(strict_types=1);

/*
 * Retrying and forgetting failed jobs (OPS-07, AUD-06; openspec:
 * background-jobs, "Retrying and forgetting failed jobs").
 */

use App\Actions\Platform\ForgetFailedJob;
use App\Actions\Platform\RetryFailedJob;
use App\Domain\Platform\FailedJobGone;
use App\Enums\AuditAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config(['queue.default' => 'database']);
    $this->admin = User::factory()->platformAdministrator()->create();
});

it('queues a retried job again on its own queue and records it', function () {
    $uuid = insertFailedJob(['attempts' => 8], queue: 'notifications');

    app(RetryFailedJob::class)->handle($this->admin, $uuid);

    $job = DB::table('jobs')->first();
    $payload = json_decode((string) $job->payload, true);
    $entries = platformAuditEntries(AuditAction::PlatformJobRetried);

    expect($job->queue)->toBe('notifications')
        ->and($payload['uuid'])->toBe($uuid)
        ->and($payload['attempts'])->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0)
        ->and($entries)->toHaveCount(1)
        ->and($entries[0]->subject_type)->toBe('failed_job')
        ->and($entries[0]->subject_public_id)->toBe($uuid)
        ->and($entries[0]->subject_label)->toBe('App\\Jobs\\Files\\CheckStoredFile')
        ->and($entries[0]->actor_public_id)->toBe($this->admin->public_id)
        ->and($entries[0]->metadata)->toBe(['queue' => 'notifications']);
});

it('deletes a forgotten job and records it', function () {
    $uuid = insertFailedJob();
    $kept = insertFailedJob();

    app(ForgetFailedJob::class)->handle($this->admin, $uuid);

    $entries = platformAuditEntries(AuditAction::PlatformJobForgotten);

    expect(DB::table('failed_jobs')->pluck('uuid')->all())->toBe([$kept])
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and($entries)->toHaveCount(1)
        ->and($entries[0]->subject_public_id)->toBe($uuid);
});

it('records nothing for a job that is already gone', function (string $action) {
    expect(fn () => app($action)->handle($this->admin, '9d3c3e4e-7f1a-4b8a-9a55-2f4b1f0e8c11'))
        ->toThrow(FailedJobGone::class);

    expect(platformAuditEntries())->toHaveCount(0)
        ->and(DB::table('jobs')->count())->toBe(0);
})->with([
    'retry' => [RetryFailedJob::class],
    'forget' => [ForgetFailedJob::class],
]);

it('keeps these entries out of every organization history', function () {
    app(ForgetFailedJob::class)->handle($this->admin, insertFailedJob());

    expect(AuditAction::forOrganizations())->not->toContain(AuditAction::PlatformJobRetried)
        ->not->toContain(AuditAction::PlatformJobForgotten)
        ->and(AuditAction::PlatformJobRetried->isPlatform())->toBeTrue()
        ->and(DB::table('audit_logs')->where('action', 'like', 'platform.job%')->count())->toBe(0);
});
