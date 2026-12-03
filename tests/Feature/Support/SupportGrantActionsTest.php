<?php

declare(strict_types=1);

use App\Actions\Support\ApproveSupportGrant;
use App\Actions\Support\CancelSupportGrant;
use App\Actions\Support\DenySupportGrant;
use App\Actions\Support\EndSupportGrant;
use App\Actions\Support\RequestSupportGrant;
use App\Domain\Support\SupportGrantRefused;
use App\Enums\AuditAction;
use App\Enums\OrganizationStatus;
use App\Enums\SupportGrantEndReason;
use App\Enums\SupportGrantState;
use App\Enums\SystemRole;
use App\Models\AuditEntry;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/*
 * Requesting, deciding and ending support grants (PRV-16, AUD-06).
 */

beforeEach(fn () => Notification::fake());

function supportSetup(): array
{
    $owner = User::factory()->inOrganization()->create();
    $organization = $owner->currentOrganization;
    $support = User::factory()->platformStaff()->create();

    return [$organization, $owner, $support];
}

function requestGrant(User $support, Organization $organization, int $hours = 4, string $reason = 'Owner reports the logo will not upload'): SupportGrant
{
    return app(RequestSupportGrant::class)->handle($support, $organization, $reason, $hours);
}

function supportEntries(Organization $organization, AuditAction $action)
{
    return withinOrganization($organization, fn () => AuditEntry::query()->where('action', $action->value)->get());
}

it('records a pending request with its reason and duration', function () {
    [$organization, , $support] = supportSetup();

    $grant = requestGrant($support, $organization);

    expect($grant->state())->toBe(SupportGrantState::Pending)
        ->and($grant->organization_id)->toBe($organization->id)
        ->and($grant->requested_by)->toBe($support->id);

    $entry = supportEntries($organization, AuditAction::SupportRequested)->sole();

    expect($entry->actor_id)->toBe($support->id)
        ->and($entry->reason)->toBe('Owner reports the logo will not upload')
        ->and($entry->changes)->toBe(['duration_hours' => ['from' => null, 'to' => 4]])
        ->and($entry->subject_public_id)->toBe($grant->public_id);
});

it('refuses a grant longer than 24 hours', function () {
    [$organization, , $support] = supportSetup();

    expect(fn () => requestGrant($support, $organization, 25))->toThrow(InvalidArgumentException::class)
        ->and(withinOrganization($organization, fn () => SupportGrant::query()->count()))->toBe(0);
});

it('refuses a request for an organization that is not active', function (OrganizationStatus $status) {
    [$organization, , $support] = supportSetup();
    $organization->forceFill(['status' => $status])->save();

    expect(fn () => requestGrant($support, $organization))->toThrow(SupportGrantRefused::class);
})->with([OrganizationStatus::Suspended, OrganizationStatus::Archived]);

it('refuses a second open grant for the same organization', function () {
    [$organization, , $support] = supportSetup();
    requestGrant($support, $organization);

    expect(fn () => requestGrant($support, $organization))
        ->toThrow(SupportGrantRefused::class, 'You already have an open support request or grant for this organization.');
});

it('allows a new request once the old one lapsed', function () {
    [$organization, , $support] = supportSetup();
    SupportGrant::factory()->lapsed()->create(['organization_id' => $organization->id, 'requested_by' => $support->id]);

    expect(requestGrant($support, $organization)->state())->toBe(SupportGrantState::Pending);
});

it('refuses a person without a platform role', function () {
    [$organization, $owner] = supportSetup();

    expect(fn () => requestGrant($owner, $organization))->toThrow(SupportGrantRefused::class);
});

it('starts the time box at approval, not at the request', function () {
    [$organization, $owner, $support] = supportSetup();

    $this->travelTo(Carbon::parse('2027-01-10 09:00:00'));
    $grant = requestGrant($support, $organization);

    $this->travelTo(Carbon::parse('2027-01-10 10:30:00'));
    $grant = app(ApproveSupportGrant::class)->handle($owner, $organization, $grant);

    expect($grant->starts_at->toDateTimeString())->toBe('2027-01-10 10:30:00')
        ->and($grant->ends_at->toDateTimeString())->toBe('2027-01-10 14:30:00')
        ->and($grant->decided_by)->toBe($owner->id)
        ->and($grant->state())->toBe(SupportGrantState::Active);

    $entry = supportEntries($organization, AuditAction::SupportApproved)->sole();

    expect($entry->actor_id)->toBe($owner->id)
        ->and($entry->changes['ends_at']['to'])->toStartWith('2027-01-10T14:30:00');

    $this->travelTo(Carbon::parse('2027-01-10 14:30:00'));
    expect($grant->state())->toBe(SupportGrantState::Expired);
});

it('lets only an owner approve', function () {
    [$organization, , $support] = supportSetup();
    $admin = User::factory()->create();
    $organization->addMember($admin, SystemRole::Administrator);
    $grant = requestGrant($support, $organization);

    expect(fn () => app(ApproveSupportGrant::class)->handle($admin, $organization, $grant))->toThrow(AuthorizationException::class)
        ->and(withinOrganization($organization, fn () => $grant->refresh()->state()))->toBe(SupportGrantState::Pending);
});

it('does not let a requester who is also an owner approve their own request', function () {
    [$organization, $owner] = supportSetup();
    $owner->forceFill(['platform_role' => 'administrator'])->save();
    $grant = requestGrant($owner, $organization);

    expect(fn () => app(ApproveSupportGrant::class)->handle($owner, $organization, $grant))
        ->toThrow(SupportGrantRefused::class, 'You cannot decide on your own support request.');
});

it('refuses to approve a lapsed request', function () {
    [$organization, $owner, $support] = supportSetup();
    $grant = requestGrant($support, $organization);

    $this->travel(SupportGrant::PENDING_HOURS + 1)->hours();

    expect(fn () => app(ApproveSupportGrant::class)->handle($owner, $organization, $grant))
        ->toThrow(SupportGrantRefused::class, 'This request has lapsed. Platform staff must request access again.');
});

it('approves only once', function () {
    [$organization, $owner, $support] = supportSetup();
    $grant = requestGrant($support, $organization);

    app(ApproveSupportGrant::class)->handle($owner, $organization, $grant);

    expect(fn () => app(ApproveSupportGrant::class)->handle($owner, $organization, $grant))->toThrow(SupportGrantRefused::class)
        ->and(supportEntries($organization, AuditAction::SupportApproved))->toHaveCount(1);
});

it('refuses a grant of another organization', function () {
    [$organization, , $support] = supportSetup();
    $otherOwner = User::factory()->inOrganization()->create();
    $grant = requestGrant($support, $organization);

    expect(fn () => app(ApproveSupportGrant::class)->handle($otherOwner, $otherOwner->currentOrganization, $grant))
        ->toThrow(ModelNotFoundException::class);
});

it('denies with a note the requester can read', function () {
    [$organization, $owner, $support] = supportSetup();
    $grant = requestGrant($support, $organization);

    $grant = app(DenySupportGrant::class)->handle($owner, $organization, $grant, 'Please call us first');

    expect($grant->state())->toBe(SupportGrantState::Denied)
        ->and($grant->decision_note)->toBe('Please call us first')
        ->and(supportEntries($organization, AuditAction::SupportDenied)->sole()->reason)->toBe('Please call us first');

    expect(fn () => app(ApproveSupportGrant::class)->handle($owner, $organization, $grant))->toThrow(SupportGrantRefused::class);
});

it('lets an owner end an active grant, for good', function () {
    [$organization, $owner, $support] = supportSetup();
    $grant = app(ApproveSupportGrant::class)->handle($owner, $organization, requestGrant($support, $organization));

    $grant = app(EndSupportGrant::class)->handle($owner, $organization, $grant);

    expect($grant->state())->toBe(SupportGrantState::Ended)
        ->and($grant->ended_by)->toBe($owner->id)
        ->and($grant->end_reason)->toBe(SupportGrantEndReason::Owner)
        ->and(supportEntries($organization, AuditAction::SupportEnded)->sole()->actor_id)->toBe($owner->id);

    expect(fn () => app(EndSupportGrant::class)->handle($owner, $organization, $grant))->toThrow(SupportGrantRefused::class);
});

it('lets the requester cancel a pending request or give up an active grant', function () {
    [$organization, $owner, $support] = supportSetup();

    $pending = app(CancelSupportGrant::class)->handle($support, requestGrant($support, $organization));
    expect($pending->state())->toBe(SupportGrantState::Cancelled)
        ->and(supportEntries($organization, AuditAction::SupportCancelled))->toHaveCount(1);

    $active = app(ApproveSupportGrant::class)->handle($owner, $organization, requestGrant($support, $organization));
    $active = app(CancelSupportGrant::class)->handle($support, $active);
    expect($active->state())->toBe(SupportGrantState::Ended)
        ->and($active->end_reason)->toBe(SupportGrantEndReason::Requester);
});

it('does not let anyone cancel a colleague\'s grant', function () {
    [$organization, , $support] = supportSetup();
    $grant = requestGrant($support, $organization);

    expect(fn () => app(CancelSupportGrant::class)->handle(User::factory()->platformStaff()->create(), $grant))
        ->toThrow(ModelNotFoundException::class);
});
