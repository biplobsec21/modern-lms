<?php

declare(strict_types=1);

use App\Actions\Teams\RenameTeam;
use App\Domain\Teams\InvalidTeamName;
use App\Events\Teams\TeamRenamed;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

it('renames the team, regenerates the slug and returns the fresh team', function () {
    Event::fake([TeamRenamed::class]);

    $actor = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Original Name']);

    $renamed = app(RenameTeam::class)->handle($actor, $team, '  Updated   Name ');

    expect($renamed->name)->toBe('Updated Name')
        ->and($renamed->slug)->toBe('updated-name');

    $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Updated Name', 'slug' => 'updated-name']);

    Event::assertDispatchedTimes(TeamRenamed::class, 1);
    Event::assertDispatched(fn (TeamRenamed $event) => $event->teamId === $team->id
        && $event->actorId === $actor->id
        && $event->previousName === 'Original Name'
        && $event->name === 'Updated Name'
        && $event->previousSlug === $team->slug
        && $event->slug === 'updated-name');
});

it('rejects a name without a URL slug and changes nothing', function () {
    Event::fake([TeamRenamed::class]);

    $team = Team::factory()->create(['name' => 'Original Name']);

    expect(fn () => app(RenameTeam::class)->handle(User::factory()->create(), $team, '!!!'))
        ->toThrow(InvalidTeamName::class);

    $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Original Name', 'slug' => $team->slug]);

    Event::assertNotDispatched(TeamRenamed::class);
});

it('does nothing when the name is unchanged', function () {
    Event::fake([TeamRenamed::class]);

    $team = Team::factory()->create(['name' => 'Original Name']);

    $result = app(RenameTeam::class)->handle(User::factory()->create(), $team, 'Original Name');

    expect($result->name)->toBe('Original Name')
        ->and($result->slug)->toBe($team->slug);

    Event::assertNotDispatched(TeamRenamed::class);
});

it('dispatches the event only after the surrounding transaction commits', function () {
    $received = [];
    Event::listen(function (TeamRenamed $event) use (&$received) {
        $received[] = $event;
    });

    $actor = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Original Name']);

    DB::transaction(function () use ($actor, $team, &$received) {
        app(RenameTeam::class)->handle($actor, $team, 'Updated Name');

        expect($received)->toBeEmpty();
    });

    expect($received)->toHaveCount(1)
        ->and($received[0]->name)->toBe('Updated Name');
});

it('never dispatches the event when the surrounding transaction rolls back', function () {
    $received = [];
    Event::listen(function (TeamRenamed $event) use (&$received) {
        $received[] = $event;
    });

    $actor = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Original Name']);

    try {
        DB::transaction(function () use ($actor, $team) {
            app(RenameTeam::class)->handle($actor, $team, 'Updated Name');

            throw new RuntimeException('later step failed');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect($received)->toBeEmpty();

    $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Original Name']);
});
