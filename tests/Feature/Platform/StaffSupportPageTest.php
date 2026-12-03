<?php

declare(strict_types=1);

use App\Enums\SupportGrantState;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Platform staff request support access and see their own grants (PRV-16).
 */

beforeEach(fn () => Notification::fake());

it('lists only the person\'s own grants, newest first', function () {
    $support = User::factory()->platformStaff()->create();
    $organization = Organization::factory()->create(['name' => 'Own Org']);
    $older = SupportGrant::factory()->denied()->create(['organization_id' => $organization->id, 'requested_by' => $support->id, 'requested_at' => now()->subDay()]);
    $active = SupportGrant::factory()->active()->create(['organization_id' => $organization->id, 'requested_by' => $support->id]);
    SupportGrant::factory()->active()->create(['organization_id' => Organization::factory()->create(['name' => 'Colleague Org'])->id]);

    $this->actingAs($support)
        ->get(route('platform.support.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/support/index')
            ->has('grants', 2)
            ->where('grants.0.publicId', $active->public_id)
            ->where('grants.0.state', SupportGrantState::Active->value)
            ->where('grants.0.canOpen', true)
            ->where('grants.0.organization.slug', $organization->slug)
            ->where('grants.1.publicId', $older->public_id)
            ->where('grants.1.decisionNote', 'Please call us first.')
            ->where('grants.1.canCancel', false));
});

it('requests access from the console', function () {
    $support = User::factory()->platformStaff()->create();
    $organization = Organization::factory()->create();

    $this->actingAs($support)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('platform.support.store'), [
            'organization' => $organization->public_id,
            'reason' => 'Owner reports the logo will not upload',
            'hours' => 4,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('platform.support.index'));

    expect(withinOrganization($organization, fn () => SupportGrant::query()->sole()->requested_by))->toBe($support->id);
});

it('gives field errors for a long grant, a short reason or an inactive organization', function () {
    $support = User::factory()->platformStaff()->create();
    $organization = Organization::factory()->create();
    $suspended = Organization::factory()->create(['status' => 'suspended']);
    $post = fn (array $input) => $this->actingAs($support)->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('platform.organizations.index'))
        ->post(route('platform.support.store'), $input);

    $post(['organization' => $organization->public_id, 'reason' => 'A good long reason', 'hours' => 25])->assertSessionHasErrors('hours');
    $post(['organization' => $organization->public_id, 'reason' => 'short', 'hours' => 4])->assertSessionHasErrors('reason');
    $post(['organization' => $suspended->public_id, 'reason' => 'A good long reason', 'hours' => 4])->assertSessionHasErrors('organization');

    expect(withinOrganization($organization, fn () => SupportGrant::query()->count()))->toBe(0);
});

it('cancels the person\'s own pending request', function () {
    $support = User::factory()->platformStaff()->create();
    $grant = SupportGrant::factory()->create(['requested_by' => $support->id]);

    $this->actingAs($support)->delete(route('platform.support.destroy', ['grant' => $grant->public_id]))->assertRedirect();

    expect(withinOrganization($grant->organization, fn () => $grant->refresh()->state()))->toBe(SupportGrantState::Cancelled);
});

it('answers not found for a colleague\'s grant', function () {
    $grant = SupportGrant::factory()->create();

    $this->actingAs(User::factory()->platformStaff()->create())
        ->delete(route('platform.support.destroy', ['grant' => $grant->public_id]))
        ->assertNotFound();

    expect(withinOrganization($grant->organization, fn () => $grant->refresh()->state()))->toBe(SupportGrantState::Pending);
});
