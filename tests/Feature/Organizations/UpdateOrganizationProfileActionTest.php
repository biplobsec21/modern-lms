<?php

declare(strict_types=1);

use App\Actions\Organizations\UpdateOrganizationProfile;
use App\Domain\Organizations\InvalidOrganizationName;
use App\Domain\Organizations\InvalidOrganizationProfile;
use App\Enums\AuditAction;
use App\Events\Organizations\OrganizationRenamed;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

it('renames the organization, keeps its slug and returns the fresh organization', function () {
    Event::fake([OrganizationRenamed::class]);

    $actor = User::factory()->create();
    $organization = Organization::factory()->create(['name' => 'Original Name']);

    $renamed = renameOrganization($actor, $organization, '  Updated   Name ');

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

    expect(fn () => renameOrganization(User::factory()->create(), $organization, '!!!'))
        ->toThrow(InvalidOrganizationName::class);

    $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Original Name', 'slug' => $organization->slug]);

    Event::assertNotDispatched(OrganizationRenamed::class);
});

it('does nothing when the name is unchanged', function () {
    Event::fake([OrganizationRenamed::class]);

    $organization = Organization::factory()->create(['name' => 'Original Name']);

    $result = renameOrganization(User::factory()->create(), $organization, 'Original Name');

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
        renameOrganization($actor, $organization, 'Updated Name');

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
            renameOrganization($actor, $organization, 'Updated Name');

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

describe('details other than the name (ORG-02, ORG-03)', function () {
    it('stores the details in their normal form and records one entry with what changed', function () {
        $actor = User::factory()->create();
        $organization = Organization::factory()->create(['name' => 'Original Name', 'timezone' => 'Asia/Dhaka', 'locale' => 'en']);

        $updated = app(UpdateOrganizationProfile::class)->handle($actor, $organization, profileData($organization, [
            'contact_email' => '  Office@Example.COM ',
            'contact_phone' => '02-9660000',
            'contact_address' => "  House 1, Road 2\nDhaka  ",
            'timezone' => 'Asia/Kolkata',
        ]));

        expect($updated->only(['contact_email', 'contact_phone', 'contact_address', 'timezone', 'locale']))->toBe([
            'contact_email' => 'office@example.com',
            'contact_phone' => '+88029660000',
            'contact_address' => "House 1, Road 2\nDhaka",
            'timezone' => 'Asia/Kolkata',
            'locale' => 'en',
        ]);

        $entry = auditEntries($organization, AuditAction::OrganizationUpdated)->sole();

        expect($entry->actor_public_id)->toBe($actor->public_id)
            ->and($entry->subject_public_id)->toBe($organization->public_id)
            ->and($entry->changes)->toBe([
                'contact_email' => ['from' => null, 'to' => 'office@example.com'],
                'contact_phone' => ['from' => null, 'to' => '+88029660000'],
                'contact_address' => ['from' => null, 'to' => "House 1, Road 2\nDhaka"],
                'timezone' => ['from' => 'Asia/Dhaka', 'to' => 'Asia/Kolkata'],
            ])
            ->and(auditEntries($organization, AuditAction::OrganizationRenamed))->toHaveCount(0);
    });

    it('records a rename and a details update separately when both change', function () {
        $organization = Organization::factory()->create(['name' => 'Original Name', 'locale' => 'en']);

        app(UpdateOrganizationProfile::class)->handle(User::factory()->create(), $organization, profileData($organization, ['name' => 'New Name', 'locale' => 'bn']));

        expect(auditEntries($organization, AuditAction::OrganizationRenamed)->sole()->changes)->toBe(['name' => ['from' => 'Original Name', 'to' => 'New Name']])
            ->and(auditEntries($organization, AuditAction::OrganizationUpdated)->sole()->changes)->toBe(['locale' => ['from' => 'en', 'to' => 'bn']]);
    });

    it('clears blank details and records nothing when nothing changes', function () {
        $organization = Organization::factory()->withContactDetails()->create();

        app(UpdateOrganizationProfile::class)->handle(User::factory()->create(), $organization, profileData($organization));
        expect(auditEntries($organization))->toHaveCount(0);

        $cleared = app(UpdateOrganizationProfile::class)->handle(User::factory()->create(), $organization, profileData($organization, ['contact_email' => ' ', 'contact_phone' => '', 'contact_address' => null]));

        expect($cleared->only(['contact_email', 'contact_phone', 'contact_address']))->toBe(['contact_email' => null, 'contact_phone' => null, 'contact_address' => null]);
    });

    it('refuses an invalid phone, time zone or language and changes nothing', function (array $overrides, string $message) {
        $organization = Organization::factory()->create(['timezone' => 'Asia/Dhaka', 'locale' => 'en']);

        expect(fn () => app(UpdateOrganizationProfile::class)->handle(User::factory()->create(), $organization, profileData($organization, $overrides)))
            ->toThrow(InvalidOrganizationProfile::class, $message);

        expect($organization->fresh()->only(['contact_phone', 'timezone', 'locale']))->toBe(['contact_phone' => null, 'timezone' => 'Asia/Dhaka', 'locale' => 'en'])
            ->and(auditEntries($organization))->toHaveCount(0);
    })->with([
        'phone' => [['contact_phone' => '12'], 'Enter a valid phone number.'],
        'time zone' => [['timezone' => 'Mars/Olympus'], 'Choose a time zone from the list.'],
        'language' => [['locale' => 'fr'], 'Choose a language from the list.'],
    ]);
});
