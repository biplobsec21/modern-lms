<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Events\Teams\TeamRenamed;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Event;

/**
 * @return array{0: User, 1: Team}
 */
function teamWithMember(TeamRole $role): array
{
    $user = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Original Name']);

    $team->members()->attach($user, ['role' => $role->value]);

    return [$user, $team];
}

it('lets an owner rename the team and announces it', function () {
    Event::fake([TeamRenamed::class]);

    [$owner, $team] = teamWithMember(TeamRole::Owner);

    $response = $this->actingAs($owner)
        ->patch(route('teams.update', $team), ['name' => 'Updated Name']);

    $response->assertRedirect(route('teams.edit', ['team' => 'updated-name']));
    $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Team updated.']);

    $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Updated Name', 'slug' => 'updated-name']);

    Event::assertDispatched(fn (TeamRenamed $event) => $event->teamId === $team->id
        && $event->actorId === $owner->id
        && $event->previousSlug === $team->slug
        && $event->slug === 'updated-name');
});

it('forbids a member without the update permission and changes nothing', function () {
    Event::fake([TeamRenamed::class]);

    [$member, $team] = teamWithMember(TeamRole::Member);

    $this->actingAs($member)
        ->patch(route('teams.update', $team), ['name' => 'Updated Name'])
        ->assertForbidden();

    $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Original Name']);

    Event::assertNotDispatched(TeamRenamed::class);
});

it('forbids a user who is not a member of the team', function () {
    Event::fake([TeamRenamed::class]);

    [, $team] = teamWithMember(TeamRole::Owner);

    $this->actingAs(User::factory()->create())
        ->patch(route('teams.update', $team), ['name' => 'Updated Name'])
        ->assertForbidden();

    $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Original Name']);

    Event::assertNotDispatched(TeamRenamed::class);
});

it('returns field errors for invalid input', function () {
    [$owner, $team] = teamWithMember(TeamRole::Owner);

    $this->actingAs($owner)
        ->patch(route('teams.update', $team), ['name' => ''])
        ->assertSessionHasErrors('name');
});

it('maps a domain rule violation to a clear message for page requests', function () {
    Event::fake([TeamRenamed::class]);

    [$owner, $team] = teamWithMember(TeamRole::Owner);

    $response = $this->actingAs($owner)
        ->from(route('teams.edit', $team))
        ->patch(route('teams.update', $team), ['name' => '!!!']);

    $response->assertRedirect(route('teams.edit', $team));
    $response->assertInertiaFlash('toast', [
        'type' => 'error',
        'message' => 'The team name must contain at least one letter or number that can be used in its web address.',
    ]);

    $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Original Name']);

    Event::assertNotDispatched(TeamRenamed::class);
});

it('maps a domain rule violation to a 409 for JSON clients', function () {
    [$owner, $team] = teamWithMember(TeamRole::Owner);

    $this->actingAs($owner)
        ->patchJson(route('teams.update', $team), ['name' => '!!!'])
        ->assertConflict()
        ->assertExactJson([
            'message' => 'The team name must contain at least one letter or number that can be used in its web address.',
        ]);
});
