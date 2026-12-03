<?php

declare(strict_types=1);

use App\Enums\OrganizationRole;
use App\Events\Organizations\OrganizationRenamed;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Event;

/**
 * @return array{0: User, 1: Organization}
 */
function organizationWithMember(OrganizationRole $role): array
{
    $user = User::factory()->create();
    $organization = Organization::factory()->create(['name' => 'Original Name']);

    $organization->addMember($user, $role);

    return [$user, $organization];
}

it('lets an owner rename the organization and announces it', function () {
    Event::fake([OrganizationRenamed::class]);

    [$owner, $organization] = organizationWithMember(OrganizationRole::Owner);

    $response = $this->actingAs($owner)
        ->patch(route('organization.settings.update', $organization), ['name' => 'Updated Name']);

    $response->assertRedirect(route('organization.settings.edit', $organization));
    $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Organization updated.']);

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Updated Name', 'slug' => $organization->slug]);

    Event::assertDispatched(fn (OrganizationRenamed $event) => $event->organizationId === $organization->id
        && $event->actorId === $owner->id
        && $event->name === 'Updated Name');
});

it('forbids a member without the update permission and changes nothing', function () {
    Event::fake([OrganizationRenamed::class]);

    [$member, $organization] = organizationWithMember(OrganizationRole::Member);

    $this->actingAs($member)
        ->patch(route('organization.settings.update', $organization), ['name' => 'Updated Name'])
        ->assertForbidden();

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Original Name']);

    Event::assertNotDispatched(OrganizationRenamed::class);
});

it('answers not found to a user who is not a member of the organization', function () {
    Event::fake([OrganizationRenamed::class]);

    [, $organization] = organizationWithMember(OrganizationRole::Owner);

    $this->actingAs(User::factory()->create())
        ->patch(route('organization.settings.update', $organization), ['name' => 'Updated Name'])
        ->assertNotFound();

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Original Name']);

    Event::assertNotDispatched(OrganizationRenamed::class);
});

it('returns field errors for invalid input', function () {
    [$owner, $organization] = organizationWithMember(OrganizationRole::Owner);

    $this->actingAs($owner)
        ->patch(route('organization.settings.update', $organization), ['name' => ''])
        ->assertSessionHasErrors('name');
});

it('maps a domain rule violation to a clear message for page requests', function () {
    Event::fake([OrganizationRenamed::class]);

    [$owner, $organization] = organizationWithMember(OrganizationRole::Owner);

    $response = $this->actingAs($owner)
        ->from(route('organization.settings.edit', $organization))
        ->patch(route('organization.settings.update', $organization), ['name' => '!!!']);

    $response->assertRedirect(route('organization.settings.edit', $organization));
    $response->assertInertiaFlash('toast', [
        'type' => 'error',
        'message' => 'The organization name must contain at least one letter or number that can be used in its web address.',
    ]);

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Original Name']);

    Event::assertNotDispatched(OrganizationRenamed::class);
});

it('maps a domain rule violation to a 409 for JSON clients', function () {
    [$owner, $organization] = organizationWithMember(OrganizationRole::Owner);

    $this->actingAs($owner)
        ->patchJson(route('organization.settings.update', $organization), ['name' => '!!!'])
        ->assertConflict()
        ->assertExactJson([
            'message' => 'The organization name must contain at least one letter or number that can be used in its web address.',
        ]);
});
