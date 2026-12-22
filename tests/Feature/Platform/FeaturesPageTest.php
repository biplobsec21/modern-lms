<?php

declare(strict_types=1);

/*
 * The platform console's features page (ORG-11, AUD-06; openspec:
 * feature-flags, "Platform features page", "Platform default and lock",
 * "Module catalogue").
 */

use App\Enums\AuditAction;
use App\Enums\Feature;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\PlatformFeatureFlag;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Features/Support.php';

beforeEach(function () {
    $this->withoutVite();

    $this->admin = User::factory()->platformAdministrator()->create();
});

/**
 * @param  array<string, mixed>  $values
 */
function setPlatformFeature(User $as, string $key, array $values, bool $confirmed = true)
{
    return test()->actingAs($as)
        ->withSession($confirmed ? ['auth.password_confirmed_at' => time()] : [])
        ->from(route('platform.features.index'))
        ->put(route('platform.features.update', ['feature' => $key]), $values);
}

function storedPlatformFlag(Feature $feature): ?PlatformFeatureFlag
{
    return PlatformFeatureFlag::query()->where('feature', $feature->value)->first();
}

it('lists every flag of the catalogue to a platform administrator', function () {
    $this->actingAs($this->admin)
        ->get(route('platform.features.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/features/index')
            ->has('flags', 25)
            // The shared list of modules that are on is not overwritten by the rows.
            ->where('features', [])
            ->where('flags.0', [
                'key' => 'learner-support-records',
                'label' => 'Learner support records',
                'summary' => 'Support cases and follow-up records for learners, with restricted access.',
                'requirements' => ['SUP'],
                'catalogueDefault' => false,
                'enabled' => false,
                'locked' => false,
                'available' => false,
                'platformOnly' => false,
            ]));
});

it('shows what the platform has set, which modules are built and which are platform-only', function () {
    availableFeatures(Feature::Gamification);
    platformFlag(Feature::Gamification, enabled: true, locked: true);

    $this->actingAs($this->admin)
        ->get(route('platform.features.index'))
        ->assertInertia(function (Assert $page) {
            $rows = collect($page->toArray()['props']['flags'])->keyBy('key');

            expect($rows['gamification'])->toMatchArray(['catalogueDefault' => false, 'enabled' => true, 'locked' => true, 'available' => true])
                // Never set: the catalogue default is in force.
                ->and($rows['retrieval-practice'])->toMatchArray(['catalogueDefault' => true, 'enabled' => true, 'locked' => false, 'available' => false])
                ->and($rows['plan-billing']['platformOnly'])->toBeTrue()
                ->and($rows->has('passkeys'))->toBeFalse();
        });
});

it('saves a default and a lock, and records it in the platform history', function () {
    setPlatformFeature($this->admin, 'ai-features', ['enabled' => false, 'locked' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('platform.features.index'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'AI features updated.']);

    expect(storedPlatformFlag(Feature::AiFeatures)?->only(['enabled', 'locked']))->toBe(['enabled' => false, 'locked' => true]);

    $entry = platformAuditEntries(AuditAction::PlatformFeatureChanged)->sole();

    expect($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->subject_public_id)->toBe('ai-features');
});

it('answers not found to platform support and to an organization owner', function (User $person) {
    $this->actingAs($person)->get(route('platform.features.index'))->assertNotFound();

    setPlatformFeature($person, 'ai-features', ['enabled' => true, 'locked' => true])->assertNotFound();

    expect(storedPlatformFlag(Feature::AiFeatures))->toBeNull();
})->with([
    'platform support' => fn () => User::factory()->platformStaff()->create(),
    'organization owner' => function () {
        $owner = User::factory()->create();
        Organization::factory()->create()->addMember($owner, SystemRole::Owner);

        return $owner;
    },
]);

it('sends a guest to the sign-in page', function () {
    $this->get(route('platform.features.index'))->assertRedirect(route('login'));
    $this->put(route('platform.features.update', ['feature' => 'ai-features']), ['enabled' => true, 'locked' => false])
        ->assertRedirect(route('login'));
});

it('asks for the password again before a change', function () {
    setPlatformFeature($this->admin, 'gamification', ['enabled' => true, 'locked' => false], confirmed: false)
        ->assertRedirect(route('password.confirm'));

    expect(storedPlatformFlag(Feature::Gamification))->toBeNull();

    setPlatformFeature($this->admin, 'gamification', ['enabled' => true, 'locked' => false])
        ->assertRedirect(route('platform.features.index'));

    expect(storedPlatformFlag(Feature::Gamification)?->enabled)->toBeTrue();
});

it('answers not found for a key that is not in the catalogue', function (string $key) {
    setPlatformFeature($this->admin, $key, ['enabled' => true, 'locked' => false])->assertNotFound();

    expect(PlatformFeatureFlag::query()->count())->toBe(0);
})->with(['passkeys', 'no-such-module']);

it('needs both values as booleans', function (array $values, string $field) {
    setPlatformFeature($this->admin, 'gamification', $values)->assertSessionHasErrors($field);

    expect(storedPlatformFlag(Feature::Gamification))->toBeNull();
})->with([
    'no default' => [['locked' => true], 'enabled'],
    'no lock' => [['enabled' => true], 'locked'],
    'a word for the default' => [['enabled' => 'sometimes', 'locked' => false], 'enabled'],
]);
