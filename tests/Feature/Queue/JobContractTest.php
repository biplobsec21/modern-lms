<?php

declare(strict_types=1);

/*
 * Queue placement and encryption of the existing queued work (openspec:
 * background-jobs, "Queues are separated by priority", "Personal data is
 * encrypted on the queue").
 */

use App\Enums\SystemRole;
use App\Jobs\Files\CheckStoredFile;
use App\Jobs\Otp\SendOtpSms;
use App\Models\Invitation;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\Organizations\OrganizationInvitation;
use App\Notifications\Support\SupportAccessRequested;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * The raw payloads waiting on the database queue (one per notification
 * channel).
 *
 * @return list<string>
 */
function storedPayloads(): array
{
    $payloads = DB::table('jobs')->pluck('payload')->map(fn ($payload) => (string) $payload)->all();

    expect($payloads)->not->toBeEmpty();

    return $payloads;
}

/** All stored payloads joined, to search for text that must not appear. */
function storedPayload(): string
{
    return implode("\n", storedPayloads());
}

function checkInvitation(): array
{
    $organization = Organization::factory()->create(['name' => 'Rupsha Training Centre']);
    $inviter = User::factory()->create(['name' => 'Nasrin Akter']);
    $organization->addMember($inviter, SystemRole::Owner);
    $invitee = User::factory()->create(['mobile' => '+8801712345678']);

    $invitation = Invitation::factory()->create([
        'organization_id' => $organization->id,
        'invitee_id' => $invitee->id,
        'mobile' => $invitee->mobile,
        'role_id' => roleTemplate(SystemRole::Teacher)->id,
        'invited_by' => $inviter->id,
        'expires_at' => now()->addDays(3),
    ]);

    return [$organization, $invitation, $invitee];
}

describe('placement', function () {
    it('puts passcode messages and invitations on the notifications queue', function () {
        Queue::fake();
        [$organization, $invitation, $invitee] = checkInvitation();

        SendOtpSms::dispatch(1, '+8801712345678', 'Your code is 482913');
        $invitee->notify(withinOrganization($organization, fn () => new OrganizationInvitation($invitation)));

        Queue::assertPushedOn('notifications', SendOtpSms::class);
        Queue::assertPushedOn('notifications', SendQueuedNotifications::class, fn (SendQueuedNotifications $job) => $job->notification instanceof OrganizationInvitation);
    });

    it('puts support access requests on the notifications queue', function () {
        Queue::fake();
        $owner = User::factory()->create();

        $owner->notify(new SupportAccessRequested('Sadia Support', 'Rupsha Training Centre', 'rupsha', 'Owner reports the logo will not upload', 2));

        Queue::assertPushedOn('notifications', SendQueuedNotifications::class);
    });

    it('puts file checks on the default queue', function () {
        Queue::fake();
        $organization = Organization::factory()->create();
        $file = MediaFile::factory()->create(['organization_id' => $organization->id]);

        withinOrganization($organization, fn () => CheckStoredFile::dispatch($file));

        Queue::assertPushedOn('default', CheckStoredFile::class);
    });

});

describe('encryption on the queue', function () {
    beforeEach(fn () => config(['queue.default' => 'database']));

    it('writes the declared tries and timeout into the stored job', function () {
        SendOtpSms::dispatch(1, '+8801712345678', 'Your code is 482913');

        $payload = json_decode(storedPayloads()[0], true);

        expect($payload['maxTries'])->toBe(3)
            ->and($payload['timeout'])->toBe(30)
            ->and(DB::table('jobs')->value('queue'))->toBe('notifications');
    });

    it('stores a passcode message without the passcode or the mobile number', function () {
        SendOtpSms::dispatch(1, '+8801712345678', 'Your code is 482913');

        expect(storedPayload())->not->toContain('482913')
            ->not->toContain('8801712345678')
            ->not->toContain('1712345678');
    });

    it('stores a support access request without the requester or the reason', function () {
        $owner = User::factory()->create();

        $owner->notify(new SupportAccessRequested('Sadia Support', 'Rupsha Training Centre', 'rupsha', 'Owner reports the logo will not upload', 2));

        expect(storedPayload())->not->toContain('Sadia Support')
            ->not->toContain('logo will not upload')
            ->not->toContain('Rupsha');
    });

    it('stores an invitation without the inviter, the organization or the invitation code', function () {
        [$organization, $invitation, $invitee] = checkInvitation();

        $invitee->notify(withinOrganization($organization, fn () => new OrganizationInvitation($invitation)));

        expect(storedPayload())->not->toContain('Nasrin Akter')
            ->not->toContain('Rupsha')
            ->not->toContain($invitation->code);
    });

    it('needs no organization to send a queued invitation on the worker', function () {
        [$organization, $invitation, $invitee] = checkInvitation();
        $invitee->notify(withinOrganization($organization, fn () => new OrganizationInvitation($invitation)));

        // The worker restores the notification with no organization selected.
        $job = unserialize(decrypt(json_decode(storedPayloads()[0], true)['data']['command']));

        expect($job->notification->toSms($invitee))->toContain('Nasrin Akter')
            ->toContain('Rupsha Training Centre');
    });
});

describe('organization in the payload envelope', function () {
    beforeEach(fn () => config(['queue.default' => 'database']));

    it('names the organization of an organization-scoped job outside the command', function () {
        $organization = Organization::factory()->create();
        $file = MediaFile::factory()->create(['organization_id' => $organization->id]);

        withinOrganization($organization, fn () => CheckStoredFile::dispatch($file));

        $payload = json_decode(storedPayloads()[0], true);

        expect($payload['organization_id'])->toBe($organization->id)
            ->and($payload['data'])->not->toHaveKey('organization_id');
    });

    it('adds no organization to a job that runs without one', function () {
        SendOtpSms::dispatch(1, '+8801712345678', 'Your code is 482913');

        expect(json_decode(storedPayloads()[0], true))->not->toHaveKey('organization_id');
    });
});
