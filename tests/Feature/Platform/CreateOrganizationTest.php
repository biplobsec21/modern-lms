<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Models\AuditEntry;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Platform administrators create organizations with their first owner from
 * the console (ORG-01), after confirming their password (SEC-05).
 */

function organizationInput(array $overrides = []): array
{
    return [
        'organization_name' => 'Dhaka Skills Academy',
        'name' => 'Rahima Khatun',
        'mobile' => '01711223344',
        'email' => 'rahima@example.com',
        'password' => 'a-long-temporary-passphrase',
        ...$overrides,
    ];
}

function confirmedAdministrator(): User
{
    $admin = User::factory()->platformAdministrator()->create();
    test()->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

    return $admin;
}

it('creates an active organization whose only owner must choose a password', function () {
    $admin = confirmedAdministrator();

    $this->post(route('platform.organizations.store'), organizationInput())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('platform.organizations.index'));

    $organization = Organization::query()->where('name', 'Dhaka Skills Academy')->sole();
    $owner = User::query()->where('mobile', '+8801711223344')->sole();

    expect($organization->isActive())->toBeTrue()
        ->and($owner->must_change_password)->toBeTrue()
        ->and($owner->email)->toBe('rahima@example.com')
        ->and(app(Access::class)->isOwner($owner, $organization))->toBeTrue()
        ->and($admin->refresh()->activeMembershipIn($organization))->toBeNull();

    $created = withinOrganization($organization, fn () => AuditEntry::query()->where('action', AuditAction::OrganizationCreated->value)->sole());

    expect($created->actor_id)->toBe($admin->id);
});

it('refuses a mobile number that already belongs to an account', function () {
    confirmedAdministrator();
    User::factory()->create(['mobile' => '+8801711223344']);
    $organizations = Organization::query()->count();

    $this->post(route('platform.organizations.store'), organizationInput())->assertSessionHasErrors('mobile');

    expect(Organization::query()->count())->toBe($organizations);
});

it('refuses an invalid mobile number', function () {
    confirmedAdministrator();

    $this->post(route('platform.organizations.store'), organizationInput(['mobile' => '12345']))->assertSessionHasErrors('mobile');

    expect(Organization::query()->where('name', 'Dhaka Skills Academy')->exists())->toBeFalse();
});

it('refuses platform support', function () {
    $support = User::factory()->platformStaff()->create();

    $this->actingAs($support)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('platform.organizations.store'), organizationInput())
        ->assertForbidden();
    $this->actingAs($support)->get(route('platform.organizations.create'))->assertForbidden();

    expect(Organization::query()->where('name', 'Dhaka Skills Academy')->exists())->toBeFalse();
});

it('asks for the password before showing the form or creating', function () {
    $admin = User::factory()->platformAdministrator()->create();

    $this->actingAs($admin)->get(route('platform.organizations.create'))->assertRedirect(route('password.confirm'));

    $this->actingAs($admin)
        ->from(route('platform.organizations.create'))
        ->post(route('platform.organizations.store'), organizationInput())
        ->assertRedirect(route('password.confirm'));

    expect(Organization::query()->where('name', 'Dhaka Skills Academy')->exists())->toBeFalse()
        ->and(session('url.intended'))->toBe(route('platform.organizations.create'));
});

it('shows the form once the password is confirmed', function () {
    confirmedAdministrator();

    $this->get(route('platform.organizations.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('platform/organizations/create'));
});
