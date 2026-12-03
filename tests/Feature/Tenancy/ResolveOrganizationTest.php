<?php

declare(strict_types=1);

/*
 * Resolving the organization from the address (TEN-02, TEN-09).
 * Suspended members, outsiders and unavailable organizations are covered in
 * tests/Feature/Organizations/OrganizationTest.php.
 */

use App\Enums\SystemRole;
use App\Http\Middleware\ResolveOrganization;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Testing\TestResponse;

pest()->group('isolation');

beforeEach(fn () => $this->withoutVite());

it('answers not found for an address that names no organization', function () {
    $this->actingAs(User::factory()->inOrganization()->create())
        ->get('/no-such-organization/dashboard')
        ->assertNotFound();
});

it('answers not found for a deleted organization, even to its members', function () {
    $member = User::factory()->inOrganization()->create();
    $organization = $member->currentOrganization;
    $organization->delete();

    $this->actingAs($member)->get("/{$organization->slug}/dashboard")->assertNotFound();
});

it('sends guests to the login page without revealing whether the organization exists', function () {
    $organization = Organization::factory()->create();

    $this->get("/{$organization->slug}/dashboard")->assertRedirect(route('login'));
    $this->get('/no-such-organization/dashboard')->assertRedirect(route('login'));
});

it('remembers the opened organization in the session and on the account', function () {
    $user = User::factory()->inOrganization()->create();
    $other = Organization::factory()->create();
    $other->addMember($user, SystemRole::Learner);

    $this->actingAs($user)
        ->get("/{$other->slug}/dashboard")
        ->assertOk()
        ->assertSessionHas(ResolveOrganization::SESSION_KEY, $other->id);

    expect($user->fresh()->current_organization_id)->toBe($other->id);
});

it('fills the organization into generated addresses for the rest of the request', function () {
    [$owner, $organization] = [User::factory()->create(), Organization::factory()->create()];
    $organization->addMember($owner, SystemRole::Owner);

    // The controller redirects with to_route() and no organization argument.
    $this->actingAs($owner)
        ->patch("/{$organization->slug}/settings/organization", profileForm($organization, ['name' => 'Renamed']))
        ->assertRedirect("/{$organization->slug}/settings/organization");
});

it('leaves no organization selected once the request is over', function () {
    $user = User::factory()->inOrganization()->create();

    $this->actingAs($user)->get(route('dashboard', $user->currentOrganization))->assertOk();

    expect(app(CurrentOrganization::class)->has())->toBeFalse();
});

it('takes the organization from the address, never from the session or the request body', function () {
    $user = User::factory()->inOrganization()->create();
    $mine = $user->currentOrganization;
    $foreign = Organization::factory()->create();

    $this->actingAs($user)
        ->withSession([ResolveOrganization::SESSION_KEY => $foreign->id])
        ->get(route('dashboard', ['organization' => $mine, 'organization_id' => $foreign->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('currentOrganization.slug', $mine->slug))
        ->assertSessionHas(ResolveOrganization::SESSION_KEY, $mine->id);
});

describe('switching organization (SEC-05)', function () {
    /**
     * Sends the session cookie a browser would, so the session id carries
     * over between requests and a change to it shows.
     */
    function visitWithSessionCookie(string $url): TestResponse
    {
        return test()->withCookie(config('session.cookie'), session()->getId())->get($url);
    }

    it('issues a new session id, keeping the sign-in and the CSRF token', function () {
        $user = User::factory()->inOrganization()->create();
        $first = $user->currentOrganization;
        $second = Organization::factory()->create();
        $second->addMember($user, SystemRole::Learner);

        $this->actingAs($user)->get(route('dashboard', $first))->assertOk();
        [$id, $token] = [session()->getId(), session()->token()];

        visitWithSessionCookie(route('dashboard', $second))->assertOk();

        expect(session()->getId())->not->toBe($id)
            ->and(session()->token())->toBe($token);
        $this->assertAuthenticatedAs($user);
    });

    it('keeps the session id between pages of the same organization', function () {
        $user = User::factory()->inOrganization()->create();
        $organization = $user->currentOrganization;

        $this->actingAs($user)->get(route('dashboard', $organization))->assertOk();
        $id = session()->getId();

        visitWithSessionCookie(route('organization.settings.edit', $organization))->assertOk();

        expect(session()->getId())->toBe($id);
    });
});
