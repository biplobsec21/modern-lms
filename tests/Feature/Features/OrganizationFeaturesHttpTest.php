<?php

declare(strict_types=1);

/*
 * Settings → Features (ORG-11, AUD-06; openspec: feature-flags,
 * "Organization features page", "Organization choice", "Locked and
 * platform-only flags cannot be changed by organizations").
 */

use App\Enums\AuditAction;
use App\Enums\Feature;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';
require_once __DIR__.'/../Users/Support.php';

beforeEach(function () {
    $this->withoutVite();

    ['organization' => $this->organization, 'owner' => $this->owner, 'admin' => $this->admin] = organizationWithStaff();
    $this->teacher = organizationUser($this->organization, SystemRole::Teacher);

    availableFeatures(Feature::DirectMessaging, Feature::RetrievalPractice, Feature::PlanBilling);
});

function featuresUrl(Organization $organization, ?string $key = null): string
{
    return $key === null
        ? route('organization.features.index', ['organization' => $organization])
        : route('organization.features.update', ['organization' => $organization, 'feature' => $key]);
}

function switchFeature(User $as, Organization $organization, string $key, mixed $enabled)
{
    return test()->actingAs($as)
        ->from(featuresUrl($organization))
        ->put(featuresUrl($organization, $key), ['enabled' => $enabled]);
}

describe('the page', function () {
    it('lists the available flags an organization may change, with state and source', function (string $who) {
        organizationFlag($this->organization, Feature::DirectMessaging, true);

        $this->actingAs($this->{$who})
            ->get(featuresUrl($this->organization))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizations/features')
                // Plan billing is available too, and is kept for the platform.
                ->has('flags', 2)
                // The shared list of modules that are on is not overwritten by the rows.
                ->where('features', ['direct-messaging', 'retrieval-practice'])
                ->where('flags.0', [
                    'key' => 'direct-messaging',
                    'label' => 'Direct messaging',
                    'summary' => 'Private messages between members.',
                    'enabled' => true,
                    'source' => 'organization-choice',
                    'locked' => false,
                ])
                ->where('flags.1.key', 'retrieval-practice')
                ->where('flags.1.enabled', true)
                ->where('flags.1.source', 'catalogue-default'));
    })->with(['owner', 'admin']);

    it('is empty while no module is available', function () {
        availableFeatures();

        $this->actingAs($this->owner)
            ->get(featuresUrl($this->organization))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('flags', 0));
    });

    it('shows a locked module with the platform\'s state', function () {
        organizationFlag($this->organization, Feature::DirectMessaging, false);
        platformFlag(Feature::DirectMessaging, enabled: true, locked: true);

        $this->actingAs($this->owner)
            ->get(featuresUrl($this->organization))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flags.0.enabled', true)
                ->where('flags.0.source', 'platform-lock')
                ->where('flags.0.locked', true));
    });

    it('shares the permission that shows the link with owners and administrators only', function () {
        $this->actingAs($this->owner)->get(route('dashboard', ['organization' => $this->organization]))
            ->assertInertia(fn (Assert $page) => $page->where('permissions', fn ($held) => collect($held)->contains('feature:manage')));

        $this->actingAs($this->teacher)->get(route('dashboard', ['organization' => $this->organization]))
            ->assertInertia(fn (Assert $page) => $page->where('permissions', fn ($held) => ! collect($held)->contains('feature:manage')));
    });
});

describe('switching', function () {
    it('switches a module on for this organization and says so', function () {
        $other = Organization::factory()->create();

        switchFeature($this->owner, $this->organization, 'direct-messaging', true)
            ->assertSessionHasNoErrors()
            ->assertRedirect(featuresUrl($this->organization))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Direct messaging is now on.']);

        expect(featureEnabled(Feature::DirectMessaging, $this->organization))->toBeTrue()
            ->and(featureEnabled(Feature::DirectMessaging, $other))->toBeFalse()
            ->and(auditEntries($this->organization, AuditAction::FeatureChanged)->sole()->actor_id)->toBe($this->owner->id);
    });

    it('lets an administrator switch a module off', function () {
        switchFeature($this->admin, $this->organization, 'retrieval-practice', false)
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Retrieval practice is now off.']);

        expect(featureEnabled(Feature::RetrievalPractice, $this->organization))->toBeFalse();
    });

    it('refuses a locked flag with the platform\'s message and changes nothing', function () {
        platformFlag(Feature::DirectMessaging, enabled: false, locked: true);

        switchFeature($this->owner, $this->organization, 'direct-messaging', true)
            ->assertRedirect(featuresUrl($this->organization))
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'The platform manages this feature. It cannot be changed here.']);

        expect(storedChoice($this->organization, Feature::DirectMessaging))->toBeNull()
            ->and(auditEntries($this->organization, AuditAction::FeatureChanged))->toHaveCount(0);
    });

    it('answers not found for a key that is unknown, not built or kept for the platform', function (string $key) {
        switchFeature($this->owner, $this->organization, $key, true)->assertNotFound();

        expect(auditEntries($this->organization, AuditAction::FeatureChanged))->toHaveCount(0);
    })->with([
        'unknown' => 'no-such-module',
        'passkeys' => 'passkeys',
        'not built yet' => 'gamification',
        'platform only' => 'plan-billing',
    ]);

    it('needs the state as a boolean', function (mixed $enabled) {
        switchFeature($this->owner, $this->organization, 'direct-messaging', $enabled)->assertSessionHasErrors('enabled');

        expect(storedChoice($this->organization, Feature::DirectMessaging))->toBeNull();
    })->with([null, 'sometimes']);
});

describe('refusals', function () {
    it('refuses a teacher on the page and on a change', function () {
        $this->actingAs($this->teacher)->get(featuresUrl($this->organization))->assertForbidden();

        switchFeature($this->teacher, $this->organization, 'direct-messaging', true)->assertForbidden();

        expect(storedChoice($this->organization, Feature::DirectMessaging))->toBeNull();
    });

    it('answers not found to an owner of another organization', function () {
        ['organization' => $elsewhere, 'owner' => $outsider] = organizationWithStaff('Elsewhere Institute');

        $this->actingAs($outsider)->get(featuresUrl($this->organization))->assertNotFound();

        switchFeature($outsider, $this->organization, 'direct-messaging', true)->assertNotFound();

        expect(storedChoice($this->organization, Feature::DirectMessaging))->toBeNull()
            ->and(storedChoice($elsewhere, Feature::DirectMessaging))->toBeNull();
    });

    it('sends a guest to the sign-in page', function () {
        $this->get(featuresUrl($this->organization))->assertRedirect(route('login'));
    });
});
