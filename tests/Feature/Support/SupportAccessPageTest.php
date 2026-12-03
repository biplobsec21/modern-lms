<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SupportGrantState;
use App\Enums\SystemRole;
use App\Models\SupportGrant;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * The organization's Support access page (PRV-16): owners decide, people who
 * may view the audit history see the list, everyone else is refused.
 */

beforeEach(fn () => Notification::fake());

function supportPage(User $viewer)
{
    return test()->actingAs($viewer)->get(route('organization.support-access.index', ['organization' => $viewer->currentOrganization->slug]));
}

it('shows an owner a pending request with approve and deny', function () {
    $owner = User::factory()->inOrganization()->create();
    $support = User::factory()->platformStaff()->create(['name' => 'Sadia Support']);
    $grant = SupportGrant::factory()->create(['organization_id' => $owner->currentOrganization->id, 'requested_by' => $support->id]);

    supportPage($owner)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/support-access')
            ->where('can.decide', true)
            ->where('grants.0.publicId', $grant->public_id)
            ->where('grants.0.requester', 'Sadia Support')
            ->where('grants.0.state', SupportGrantState::Pending->value)
            ->where('grants.0.can', ['approve' => true, 'deny' => true, 'end' => false])
            ->missing('grants.0.id'));
});

it('shows an auditor the list without actions', function () {
    $owner = User::factory()->inOrganization()->create();
    $organization = $owner->currentOrganization;
    $auditor = User::factory()->create();
    $organization->addMember($auditor, SystemRole::Learner);
    grantRole($auditor, $organization, customRole($organization, 'Auditor', [Permission::ViewAudit]));
    $auditor->rememberOrganization($organization);
    SupportGrant::factory()->create(['organization_id' => $organization->id]);

    supportPage($auditor)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.decide', false)
            ->where('grants.0.can', ['approve' => false, 'deny' => false, 'end' => false]));
});

it('refuses a learner', function () {
    $learner = User::factory()->inOrganization(role: SystemRole::Learner)->create();

    supportPage($learner)->assertForbidden();
});

it('lets an owner approve, deny and end through the page', function () {
    $owner = User::factory()->inOrganization()->create();
    $organization = $owner->currentOrganization;
    $first = SupportGrant::factory()->create(['organization_id' => $organization->id]);
    $second = SupportGrant::factory()->create(['organization_id' => $organization->id]);
    $route = fn (string $action, SupportGrant $grant) => route("organization.support-access.{$action}", ['organization' => $organization->slug, 'supportGrant' => $grant->public_id]);

    $this->actingAs($owner)->post($route('approve', $first))->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($owner)->post($route('deny', $second), ['note' => 'Call us first'])->assertRedirect();
    $this->actingAs($owner)->post($route('end', $first))->assertRedirect();

    withinOrganization($organization, function () use ($first, $second) {
        expect($first->refresh()->state())->toBe(SupportGrantState::Ended)
            ->and($second->refresh()->state())->toBe(SupportGrantState::Denied)
            ->and($second->decision_note)->toBe('Call us first');
    });
});

it('refuses an administrator who is not an owner', function () {
    $admin = User::factory()->inOrganization(role: SystemRole::Administrator)->create();
    $organization = $admin->currentOrganization;
    $grant = SupportGrant::factory()->create(['organization_id' => $organization->id]);

    $this->actingAs($admin)
        ->post(route('organization.support-access.approve', ['organization' => $organization->slug, 'supportGrant' => $grant->public_id]))
        ->assertForbidden();

    expect(withinOrganization($organization, fn () => $grant->refresh()->state()))->toBe(SupportGrantState::Pending);
});

it('answers not found to an owner of another organization', function () {
    $ownerA = User::factory()->inOrganization()->create();
    $ownerB = User::factory()->inOrganization()->create();
    $grant = SupportGrant::factory()->create(['organization_id' => $ownerA->currentOrganization->id]);

    $this->actingAs($ownerB)
        ->post(route('organization.support-access.approve', ['organization' => $ownerB->currentOrganization->slug, 'supportGrant' => $grant->public_id]))
        ->assertNotFound();

    expect(withinOrganization($ownerA->currentOrganization, fn () => $grant->refresh()->state()))->toBe(SupportGrantState::Pending);
});
