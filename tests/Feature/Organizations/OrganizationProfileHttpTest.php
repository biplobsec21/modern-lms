<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Events\Organizations\OrganizationRenamed;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Event;

/**
 * @return array{0: User, 1: Organization}
 */
function organizationWithMember(SystemRole $role): array
{
    $user = User::factory()->create();
    $organization = Organization::factory()->create(['name' => 'Original Name']);

    $organization->addMember($user, $role);

    return [$user, $organization];
}

it('lets an owner rename the organization and announces it', function () {
    Event::fake([OrganizationRenamed::class]);

    [$owner, $organization] = organizationWithMember(SystemRole::Owner);

    $response = $this->actingAs($owner)
        ->patch(route('organization.settings.update', $organization), profileForm($organization, ['name' => 'Updated Name']));

    $response->assertRedirect(route('organization.settings.edit', $organization));
    $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Organization updated.']);

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Updated Name', 'slug' => $organization->slug]);

    Event::assertDispatched(fn (OrganizationRenamed $event) => $event->organizationId === $organization->id
        && $event->actorId === $owner->id
        && $event->name === 'Updated Name');
});

it('forbids a member without the update permission and changes nothing', function () {
    Event::fake([OrganizationRenamed::class]);

    [$member, $organization] = organizationWithMember(SystemRole::Learner);

    $this->actingAs($member)
        ->patch(route('organization.settings.update', $organization), profileForm($organization, ['name' => 'Updated Name']))
        ->assertForbidden();

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Original Name']);

    Event::assertNotDispatched(OrganizationRenamed::class);
});

it('answers not found to a user who is not a member of the organization', function () {
    Event::fake([OrganizationRenamed::class]);

    [, $organization] = organizationWithMember(SystemRole::Owner);

    $this->actingAs(User::factory()->create())
        ->patch(route('organization.settings.update', $organization), profileForm($organization, ['name' => 'Updated Name']))
        ->assertNotFound();

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Original Name']);

    Event::assertNotDispatched(OrganizationRenamed::class);
});

it('returns field errors for invalid input', function () {
    [$owner, $organization] = organizationWithMember(SystemRole::Owner);

    $this->actingAs($owner)
        ->patch(route('organization.settings.update', $organization), profileForm($organization, ['name' => '']))
        ->assertSessionHasErrors('name');
});

it('maps a domain rule violation to a clear message for page requests', function () {
    Event::fake([OrganizationRenamed::class]);

    [$owner, $organization] = organizationWithMember(SystemRole::Owner);

    $response = $this->actingAs($owner)
        ->from(route('organization.settings.edit', $organization))
        ->patch(route('organization.settings.update', $organization), profileForm($organization, ['name' => '!!!']));

    $response->assertRedirect(route('organization.settings.edit', $organization));
    $response->assertInertiaFlash('toast', [
        'type' => 'error',
        'message' => 'The organization name must contain at least one letter or number that can be used in its web address.',
    ]);

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Original Name']);

    Event::assertNotDispatched(OrganizationRenamed::class);
});

it('maps a domain rule violation to a 409 for JSON clients', function () {
    [$owner, $organization] = organizationWithMember(SystemRole::Owner);

    $this->actingAs($owner)
        ->patchJson(route('organization.settings.update', $organization), profileForm($organization, ['name' => '!!!']))
        ->assertConflict()
        ->assertExactJson([
            'message' => 'The organization name must contain at least one letter or number that can be used in its web address.',
        ]);
});

describe('the organization profile (ORG-02, ORG-03)', function () {
    it('lets an owner set contact details, time zone and language', function () {
        [$owner, $organization] = organizationWithMember(SystemRole::Owner);

        $this->actingAs($owner)
            ->patch(route('organization.settings.update', $organization), profileForm($organization, [
                'contact_email' => 'office@example.com',
                'contact_phone' => '+880 2-9660000',
                'contact_address' => 'House 1, Road 2, Dhaka',
                'timezone' => 'Asia/Kolkata',
                'locale' => 'bn',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('organization.settings.edit', $organization));

        $this->actingAs($owner)
            ->get(route('organization.settings.edit', $organization))
            ->assertInertia(fn ($page) => $page
                ->where('profile', [
                    'name' => 'Original Name',
                    'contactEmail' => 'office@example.com',
                    'contactPhone' => '+88029660000',
                    'contactAddress' => 'House 1, Road 2, Dhaka',
                    'timezone' => 'Asia/Kolkata',
                    'locale' => 'bn',
                    'status' => 'active',
                    'logo' => null,
                ])
                ->where('locales', [['value' => 'en', 'label' => 'English'], ['value' => 'bn', 'label' => 'বাংলা']])
                ->where('timezones', fn ($zones) => collect($zones)->contains('Asia/Dhaka') && collect($zones)->contains('UTC')));
    });

    it('gives field errors for invalid values and changes nothing', function (array $overrides, string $field) {
        [$owner, $organization] = organizationWithMember(SystemRole::Owner);
        $before = $organization->fresh()->only(['contact_email', 'contact_phone', 'timezone', 'locale']);

        $this->actingAs($owner)
            ->patch(route('organization.settings.update', $organization), profileForm($organization, $overrides))
            ->assertSessionHasErrors($field);

        expect($organization->fresh()->only(['contact_email', 'contact_phone', 'timezone', 'locale']))->toBe($before);
    })->with([
        'email' => [['contact_email' => 'not-an-email'], 'contact_email'],
        'phone' => [['contact_phone' => '12345'], 'contact_phone'],
        'letters in phone' => [['contact_phone' => '01712-ABCDEF'], 'contact_phone'],
        'address too long' => [['contact_address' => str_repeat('a', 501)], 'contact_address'],
        'time zone' => [['timezone' => 'Mars/Olympus'], 'timezone'],
        'missing time zone' => [['timezone' => ''], 'timezone'],
        'language' => [['locale' => 'fr'], 'locale'],
    ]);

    it('refuses other profile values from a member without the permission, before validating', function () {
        [$member, $organization] = organizationWithMember(SystemRole::Teacher);

        $this->actingAs($member)
            ->patch(route('organization.settings.update', $organization), profileForm($organization, ['timezone' => 'Asia/Kolkata', 'contact_email' => 'bad']))
            ->assertForbidden();

        expect($organization->fresh()->timezone)->not->toBe('Asia/Kolkata');
    });
});
