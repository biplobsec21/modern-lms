<?php

declare(strict_types=1);

use App\Actions\Organizations\RenameOrganization;
use App\Domain\Organizations\InvalidOrganizationName;
use App\Events\Organizations\OrganizationRenamed;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

it('renames the organization, keeps its slug and returns the fresh organization', function () {
    Event::fake([OrganizationRenamed::class]);

    $actor = User::factory()->create();
    $organization = Organization::factory()->create(['name' => 'Original Name']);

    $renamed = app(RenameOrganization::class)->handle($actor, $organization, '  Updated   Name ');

    expect($renamed->name)->toBe('Updated Name')
        ->and($renamed->slug)->toBe($organization->slug);

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Updated Name', 'slug' => $organization->slug]);

    Event::assertDispatchedTimes(OrganizationRenamed::class, 1);
    Event::assertDispatched(fn (OrganizationRenamed $event) => $event->organizationId === $organization->id
        && $event->actorId === $actor->id
        && $event->previousName === 'Original Name'
        && $event->name === 'Updated Name');
});

it('rejects a name without a URL slug and changes nothing', function () {
    Event::fake([OrganizationRenamed::class]);

    $organization = Organization::factory()->create(['name' => 'Original Name']);

    expect(fn () => app(RenameOrganization::class)->handle(User::factory()->create(), $organization, '!!!'))
        ->toThrow(InvalidOrganizationName::class);

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Original Name', 'slug' => $organization->slug]);

    Event::assertNotDispatched(OrganizationRenamed::class);
});

it('does nothing when the name is unchanged', function () {
    Event::fake([OrganizationRenamed::class]);

    $organization = Organization::factory()->create(['name' => 'Original Name']);

    $result = app(RenameOrganization::class)->handle(User::factory()->create(), $organization, 'Original Name');

    expect($result->name)->toBe('Original Name')
        ->and($result->slug)->toBe($organization->slug);

    Event::assertNotDispatched(OrganizationRenamed::class);
});

it('dispatches the event only after the surrounding transaction commits', function () {
    $received = [];
    Event::listen(function (OrganizationRenamed $event) use (&$received) {
        $received[] = $event;
    });

    $actor = User::factory()->create();
    $organization = Organization::factory()->create(['name' => 'Original Name']);

    DB::transaction(function () use ($actor, $organization, &$received) {
        app(RenameOrganization::class)->handle($actor, $organization, 'Updated Name');

        expect($received)->toBeEmpty();
    });

    expect($received)->toHaveCount(1)
        ->and($received[0]->name)->toBe('Updated Name');
});

it('never dispatches the event when the surrounding transaction rolls back', function () {
    $received = [];
    Event::listen(function (OrganizationRenamed $event) use (&$received) {
        $received[] = $event;
    });

    $actor = User::factory()->create();
    $organization = Organization::factory()->create(['name' => 'Original Name']);

    try {
        DB::transaction(function () use ($actor, $organization) {
            app(RenameOrganization::class)->handle($actor, $organization, 'Updated Name');

            throw new RuntimeException('later step failed');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect($received)->toBeEmpty();

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Original Name']);
});

it('refuses to change a slug after creation', function () {
    $organization = Organization::factory()->create(['slug' => 'fixed-slug']);

    expect(fn () => $organization->update(['slug' => 'another-slug']))->toThrow(LogicException::class);

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'slug' => 'fixed-slug']);
});
