<?php

declare(strict_types=1);

/*
 * The queues page (OPS-06, OPS-07, NFR-04; openspec: background-jobs, "Queue
 * status page", "Retrying and forgetting failed jobs").
 */

use App\Actions\Otp\IssueOtp;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\OtpPurpose;
use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\User;
use App\Support\Platform\QueueFigures;
use App\Support\Platform\QueueStatus;
use App\Support\Sms\SmsSender;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Platform\FakeQueueStatus;

beforeEach(function () {
    $this->status = new FakeQueueStatus(true, [
        new QueueFigures('assessments', 0, 0),
        new QueueFigures('notifications', 12, 45),
        new QueueFigures('default', 3, null),
        new QueueFigures('bulk', 0, 0),
    ]);
    $this->app->instance(QueueStatus::class, $this->status);
    $this->admin = User::factory()->platformAdministrator()->create();
});

it('shows an administrator each queue with its pending jobs and wait', function () {
    $this->actingAs($this->admin)
        ->get(route('platform.queues.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/queues/index')
            ->where('status.workersRunning', true)
            ->has('status.queues', 4)
            ->where('status.queues.1', ['name' => 'notifications', 'pending' => 12, 'waitSeconds' => 45])
            ->where('status.queues.2', ['name' => 'default', 'pending' => 3, 'waitSeconds' => null])
            ->has('failedJobs.data', 0)
            ->where('failedJobs.meta.per_page', 25));
});

it('says when no workers are running', function () {
    $this->status->running = false;

    $this->actingAs($this->admin)
        ->get(route('platform.queues.index'))
        ->assertInertia(fn (Assert $page) => $page->where('status.workersRunning', false));
});

it('lists failed jobs by name, queue, organization, time and exception class', function () {
    $organization = Organization::factory()->create(['slug' => 'rupsha']);
    $uuid = insertFailedJob(['organization_id' => $organization->id], failedAt: now()->subMinute());

    $this->actingAs($this->admin)
        ->get(route('platform.queues.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('failedJobs.data', 1)
            ->where('failedJobs.data.0', [
                'uuid' => $uuid,
                'job' => 'CheckStoredFile',
                'queue' => 'default',
                'organization' => 'rupsha',
                'failedAt' => now()->subMinute()->startOfSecond()->toJSON(),
                'exception' => 'RuntimeException',
            ]));
});

it('shows a failed passcode message without the mobile number or the passcode', function () {
    config(['queue.default' => 'database']);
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
        Artisan::call('queue:work', ['--queue' => 'notifications', '--once' => true, '--sleep' => 0]);
        $this->travel(60)->seconds();
    }

    preg_match('/\b(\d{6})\b/', $sender->messages[0], $matches);

    $response = $this->actingAs($this->admin)->get(route('platform.queues.index'));
    $props = json_encode($response->viewData('page')['props']);

    $response->assertInertia(fn (Assert $page) => $page
        ->where('failedJobs.data.0.job', 'SendOtpSms')
        ->where('failedJobs.data.0.queue', 'notifications')
        ->where('failedJobs.data.0.exception', 'SmsDeliveryFailed'));

    expect($props)->not->toContain($matches[1])
        ->not->toContain('1712345678');
});

it('answers not found to everyone but platform administrators', function (Closure $makeUser) {
    $user = $makeUser();
    $uuid = insertFailedJob();

    $this->actingAs($user)->get(route('platform.queues.index'))->assertNotFound();
    $this->actingAs($user)->post(route('platform.queues.failed.retry', $uuid))->assertNotFound();
    $this->actingAs($user)->delete(route('platform.queues.failed.destroy', $uuid))->assertNotFound();

    expect(DB::table('failed_jobs')->count())->toBe(1)
        ->and(platformAuditEntries())->toHaveCount(0);
})->with([
    'platform support' => [fn () => User::factory()->platformStaff()->create()],
    'organization owner' => [fn () => User::factory()->inOrganization()->create()],
]);

it('sends a visitor who is not signed in to the sign-in page', function () {
    $this->get(route('platform.queues.index'))->assertRedirect(route('login'));
});

it('answers not found for an identifier that is not a uuid', function () {
    $this->actingAs($this->admin)->post('/platform/queues/failed/123/retry')->assertNotFound();
});

it('retries a failed job and says so', function () {
    config(['queue.default' => 'database']);
    $uuid = insertFailedJob();

    $this->actingAs($this->admin)
        ->post(route('platform.queues.failed.retry', $uuid))
        ->assertRedirect(route('platform.queues.index'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'The job is queued again.']);

    expect(DB::table('failed_jobs')->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(1)
        ->and(platformAuditEntries(AuditAction::PlatformJobRetried))->toHaveCount(1);
});

it('forgets a failed job and says so', function () {
    $uuid = insertFailedJob();

    $this->actingAs($this->admin)
        ->delete(route('platform.queues.failed.destroy', $uuid))
        ->assertRedirect(route('platform.queues.index'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'The failed job was deleted.']);

    expect(DB::table('failed_jobs')->count())->toBe(0)
        ->and(platformAuditEntries(AuditAction::PlatformJobForgotten))->toHaveCount(1);
});

it('says a job that someone else already handled no longer exists', function () {
    $uuid = insertFailedJob();
    DB::table('failed_jobs')->delete();

    $this->actingAs($this->admin)
        ->post(route('platform.queues.failed.retry', $uuid))
        ->assertRedirect(route('platform.queues.index'))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'This failed job no longer exists.']);

    expect(platformAuditEntries())->toHaveCount(0);
});
