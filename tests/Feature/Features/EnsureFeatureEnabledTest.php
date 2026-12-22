<?php

declare(strict_types=1);

/*
 * Routes of a module that is off do not respond, and pages are told which
 * modules are on (ORG-11; openspec: feature-flags, "A module that is off
 * does not respond", "Resolving the state of a module").
 */

use App\Actions\Features\SetOrganizationFeature;
use App\Enums\Feature;
use App\Enums\SystemRole;
use App\Http\Middleware\ResolveOrganization;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';
require_once __DIR__.'/../Users/Support.php';

beforeEach(function () {
    $this->withoutVite();

    ['organization' => $this->organization, 'owner' => $this->owner, 'member' => $this->member] = organizationWithStaff();

    availableFeatures(Feature::DirectMessaging);

    // No optional module has routes yet, so the test registers one the way
    // a module will: under /{organization}/ with the feature middleware.
    Route::middleware(['web', 'auth', ResolveOrganization::class, 'feature:direct-messaging'])
        ->get('{organization}/gated-module', fn () => 'module page');
});

function gatedUrl(string $slug): string
{
    return "/{$slug}/gated-module";
}

describe('the route gate', function () {
    it('answers not found while the module is off, even to an owner', function () {
        $this->actingAs($this->owner)->get(gatedUrl($this->organization->slug))->assertNotFound();
    });

    it('serves the page once the module is on', function () {
        organizationFlag($this->organization, Feature::DirectMessaging, true);

        $this->actingAs($this->member)->get(gatedUrl($this->organization->slug))->assertOk()->assertSee('module page');
    });

    it('stops serving on the request after the module is switched off', function () {
        organizationFlag($this->organization, Feature::DirectMessaging, true);

        $this->actingAs($this->member)->get(gatedUrl($this->organization->slug))->assertOk();

        app(SetOrganizationFeature::class)->handle($this->owner, $this->organization, Feature::DirectMessaging, false);

        $this->actingAs($this->member)->get(gatedUrl($this->organization->slug))->assertNotFound();
    });

    it('follows the organization in the address, not the person', function () {
        ['organization' => $other] = organizationWithStaff('Elsewhere Institute');
        $other->addMember($this->member, SystemRole::Learner);
        organizationFlag($this->organization, Feature::DirectMessaging, true);

        $this->actingAs($this->member)->get(gatedUrl($this->organization->slug))->assertOk();
        $this->actingAs($this->member)->get(gatedUrl($other->slug))->assertNotFound();
    });

    it('stays off for a module that is not built, whatever is stored', function () {
        availableFeatures();
        organizationFlag($this->organization, Feature::DirectMessaging, true);
        platformFlag(Feature::DirectMessaging, enabled: true, locked: true);

        $this->actingAs($this->owner)->get(gatedUrl($this->organization->slug))->assertNotFound();
    });

    it('throws on a route that has no organization', function () {
        Route::middleware(['web', 'auth', 'feature:direct-messaging'])->get('gated-without-organization', fn () => 'never');

        $this->withoutExceptionHandling();

        expect(fn () => $this->actingAs($this->owner)->get('/gated-without-organization'))
            ->toThrow(LogicException::class, 'needs a route under /{organization}/');
    });
});

describe('page data', function () {
    it('lists a module only on the pages of the organization where it is on', function () {
        ['organization' => $other] = organizationWithStaff('Elsewhere Institute');
        $other->addMember($this->member, SystemRole::Learner);
        organizationFlag($this->organization, Feature::DirectMessaging, true);

        $this->actingAs($this->member)->get(route('dashboard', ['organization' => $this->organization]))
            ->assertInertia(fn (Assert $page) => $page->where('features', ['direct-messaging']));

        $this->actingAs($this->member)->get(route('dashboard', ['organization' => $other]))
            ->assertInertia(fn (Assert $page) => $page->where('features', []));
    });

    it('is an empty list on a page without an organization', function () {
        platformFlag(Feature::DirectMessaging, enabled: true, locked: true);

        $this->actingAs(User::factory()->create())->get(route('no-organization'))
            ->assertInertia(fn (Assert $page) => $page->where('features', []));

        $this->actingAs(User::factory()->platformAdministrator()->create())->get(route('platform.organizations.index'))
            ->assertInertia(fn (Assert $page) => $page->where('features', []));
    });
});
