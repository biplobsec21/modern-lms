<?php

declare(strict_types=1);

/*
 * After-commit dispatch is the default on every queue connection (COM-08,
 * OPS-06; openspec: background-jobs, "Work is dispatched only after its
 * transaction commits"). Tests run on the `sync` connection, which honours
 * the same setting.
 */

use App\Actions\Invitations\CreateInvitation;
use App\Actions\Support\RequestSupportGrant;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Sms\SmsSender;
use Illuminate\Support\Facades\DB;
use Tests\Support\Jobs\RecordingJob;
use Tests\Support\RecordingSmsSender;

beforeEach(function () {
    RecordingJob::$runs = [];
    $this->sms = new RecordingSmsSender;
    app()->instance(SmsSender::class, $this->sms);
});

it('turns after-commit dispatch on for every queue connection in use', function () {
    foreach (['sync', 'database', 'redis'] as $connection) {
        expect(config("queue.connections.{$connection}.after_commit"))->toBeTrue("{$connection} must dispatch after commit");
    }
});

it('runs nothing that was dispatched in a transaction that rolled back', function () {
    try {
        DB::transaction(function () {
            RecordingJob::dispatch('rolled back');

            throw new RuntimeException('roll back');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect(RecordingJob::$runs)->toBe([]);
});

it('waits for the commit before running work dispatched in a transaction', function () {
    DB::transaction(function () {
        RecordingJob::dispatch('committed');

        expect(RecordingJob::$runs)->toBe([]);
    });

    expect(RecordingJob::$runs)->toBe(['committed']);
});

it('sends no invitation message when the invitation is rolled back', function () {
    $owner = User::factory()->inOrganization()->create();
    $organization = $owner->currentOrganization;
    $invitee = User::factory()->create(['mobile' => '+8801712345678']);

    try {
        DB::transaction(function () use ($owner, $organization, $invitee) {
            withinOrganization($organization, fn () => app(CreateInvitation::class)
                ->handle($owner, $organization, $invitee, roleTemplate(SystemRole::Teacher)));

            throw new RuntimeException('roll back');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect($this->sms->sent)->toBe([]);
});

it('notifies each owner once when a support request commits', function () {
    $owner = User::factory()->inOrganization()->create(['mobile' => '+8801711111111']);
    /** @var Organization $organization */
    $organization = $owner->currentOrganization;
    $support = User::factory()->platformStaff()->create();

    app(RequestSupportGrant::class)->handle($support, $organization, 'Owner reports the logo will not upload', 2);

    expect(collect($this->sms->sent)->where('mobile', '+8801711111111'))->toHaveCount(1);
});
