<?php

declare(strict_types=1);

use App\Actions\Support\RequestSupportGrant;
use App\Enums\MembershipStatus;
use App\Enums\SystemRole;
use App\Models\Membership;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Support\SupportAccessRequested;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/*
 * Active owners are told about a support request by SMS and email (PRV-16).
 */

beforeEach(fn () => Notification::fake());

it('tells every active owner, not a suspended one', function () {
    $first = User::factory()->inOrganization()->create(['email' => 'first@example.com']);
    $organization = $first->currentOrganization;
    $second = User::factory()->withoutEmail()->create();
    $suspended = User::factory()->create();
    $organization->addMember($second, SystemRole::Owner);
    $organization->addMember($suspended, SystemRole::Owner);
    withinOrganization($organization, fn () => Membership::query()->where('user_id', $suspended->id)->update(['status' => MembershipStatus::Suspended]));
    $support = User::factory()->platformStaff()->create(['name' => 'Sadia Support']);

    app(RequestSupportGrant::class)->handle($support, $organization, 'Owner reports the logo will not upload', 6);

    Notification::assertSentTo($first, SupportAccessRequested::class, function (SupportAccessRequested $notification, array $channels) use ($first, $organization) {
        $sms = $notification->toSms($first);

        return $channels === [SmsChannel::class, 'mail']
            && str_contains($sms, 'Sadia Support')
            && str_contains($sms, '6 hours')
            && str_contains($sms, 'Owner reports the logo')
            && str_contains($sms, route('organization.support-access.index', ['organization' => $organization->slug]));
    });
    Notification::assertSentTo($second, SupportAccessRequested::class, fn ($notification, array $channels) => $channels === [SmsChannel::class]);
    Notification::assertNotSentTo($suspended, SupportAccessRequested::class);
    Notification::assertNotSentTo($support, SupportAccessRequested::class);
});

it('sends nothing when the request is rolled back', function () {
    $owner = User::factory()->inOrganization()->create();
    $support = User::factory()->platformStaff()->create();

    DB::beginTransaction();
    app(RequestSupportGrant::class)->handle($support, $owner->currentOrganization, 'Owner reports the logo will not upload', 4);
    DB::rollBack();

    Notification::assertNothingSent();
});

it('names the requester, reason and duration in the email', function () {
    $owner = User::factory()->inOrganization()->create(['email' => 'owner@example.com']);
    $notification = new SupportAccessRequested('Sadia Support', 'Dhaka Academy', 'dhaka-academy', 'Owner reports the logo will not upload', 4);

    $mail = $notification->toMail($owner);
    $text = implode("\n", [...$mail->introLines, ...$mail->outroLines]);

    expect($mail->subject)->toBe('Support access requested for Dhaka Academy')
        ->and($text)->toContain('Sadia Support')
        ->and($text)->toContain('4 hours')
        ->and($text)->toContain('Owner reports the logo will not upload')
        ->and($mail->actionUrl)->toBe(route('organization.support-access.index', ['organization' => 'dhaka-academy']));
});
