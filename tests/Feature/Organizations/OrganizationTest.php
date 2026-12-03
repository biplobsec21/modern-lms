<?php

declare(strict_types=1);

/*
 * Organizations (openspec: tenancy-kernel, specs/organizations).
 */

use App\Actions\Organizations\CreateOrganization;
use App\Domain\Organizations\InvalidOrganizationName;
use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Enums\SystemRole;
use App\Models\Branch;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withoutVite());

// --- Organization record ----------------------------------------------------

it('creates an active organization with a derived slug and the platform defaults', function () {
    config(['lms.default_timezone' => 'Asia/Dhaka', 'app.locale' => 'en']);
    $owner = User::factory()->create();

    $organization = app(CreateOrganization::class)->handle($owner, '  Dhaka   Skills Institute ');

    expect($organization->name)->toBe('Dhaka Skills Institute')
        ->and($organization->slug)->toBe('dhaka-skills-institute')
        ->and($organization->status)->toBe(OrganizationStatus::Active)
        ->and($organization->timezone)->toBe('Asia/Dhaka')
        ->and($organization->locale)->toBe('en')
        ->and($organization->public_id)->toHaveLength(26)
        ->and($owner->fresh()->ownsOrganization($organization))->toBeTrue()
        ->and($owner->fresh()->current_organization_id)->toBe($organization->id);
});

it('rejects an unknown status at the database', function () {
    $organization = Organization::factory()->create();

    expect(fn () => DB::table('organizations')->where('id', $organization->id)->update(['status' => 'closed']))
        ->toThrow(QueryException::class);
});

it('rejects a name that yields no slug', function () {
    expect(fn () => app(CreateOrganization::class)->handle(User::factory()->create(), '!!!'))
        ->toThrow(InvalidOrganizationName::class);

    expect(Organization::count())->toBe(0);
});

// --- Slugs ------------------------------------------------------------------

it('gives a duplicate name its own slug, counting deleted organizations too', function () {
    $creator = app(CreateOrganization::class);

    $first = $creator->handle(User::factory()->create(), 'Acme Training');
    $first->delete();
    $second = $creator->handle(User::factory()->create(), 'Acme Training');
    $third = $creator->handle(User::factory()->create(), 'Acme Training');

    expect([$first->slug, $second->slug, $third->slug])
        ->toBe(['acme-training', 'acme-training-2', 'acme-training-3']);
});

it('never hands out a reserved word or an application path as a slug', function (string $name) {
    $organization = app(CreateOrganization::class)->handle(User::factory()->create(), $name);

    expect($organization->slug)->toBe(str($name)->slug().'-2');
})->with(['Settings', 'Login', 'Users', 'No Organization']);

// --- Organizations are created only by operators ---------------------------

it('offers no web route to create, delete, leave or switch organizations', function () {
    foreach (['organizations.index', 'organizations.store', 'organizations.destroy', 'organizations.leave', 'organizations.switch'] as $name) {
        expect(Route::has($name))->toBeFalse("Route [{$name}] should not exist.");
    }

    $owner = User::factory()->inOrganization()->create();
    $organization = $owner->currentOrganization;

    $this->actingAs($owner)->post('/settings/organizations', ['name' => 'Mine'])->assertNotFound();
    $this->actingAs($owner)->delete("/{$organization->slug}/settings/organization")->assertMethodNotAllowed();

    expect(Organization::count())->toBe(1)
        ->and($organization->fresh())->not->toBeNull();
});

it('denies create and delete in the policy to organization members, owners included', function () {
    $owner = User::factory()->inOrganization()->create();

    expect($owner->can('create', Organization::class))->toBeFalse()
        ->and($owner->can('delete', $owner->currentOrganization))->toBeFalse();
});

// --- Lifecycle status limits access ----------------------------------------

it('tells members of a suspended or archived organization it is not available', function (OrganizationStatus $status) {
    $member = User::factory()->inOrganization()->create();
    $organization = $member->currentOrganization;
    $organization->update(['status' => $status]);

    $this->actingAs($member)
        ->get(route('dashboard', $organization))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/unavailable')
            ->where('organizationName', $organization->name)
            ->missing('stats'));
})->with([OrganizationStatus::Suspended, OrganizationStatus::Archived]);

it('answers not found, not "unavailable", to outsiders of a suspended organization', function () {
    $organization = Organization::factory()->suspended()->create();

    $this->actingAs(User::factory()->inOrganization()->create())
        ->get(route('dashboard', $organization))
        ->assertNotFound();
});

// --- Branches ---------------------------------------------------------------

it('allows the same branch code in two organizations but not twice in one', function () {
    [$a, $b] = Organization::factory()->count(2)->create();

    Branch::factory()->create(['organization_id' => $a->id, 'code' => 'DHK']);
    Branch::factory()->create(['organization_id' => $b->id, 'code' => 'DHK']);

    expect(fn () => Branch::factory()->create(['organization_id' => $a->id, 'code' => 'DHK']))
        ->toThrow(QueryException::class);

    expect(withinOrganization($a, fn () => Branch::count()))->toBe(1);
});

// --- Membership status ------------------------------------------------------

it('treats a suspended membership as no membership, from the very next request', function () {
    $member = User::factory()->inOrganization(role: SystemRole::Administrator)->create();
    $organization = $member->currentOrganization;

    $this->actingAs($member)->get(route('dashboard', $organization))->assertOk();

    withinOrganization($organization, fn () => Membership::query()
        ->where('user_id', $member->id)
        ->update(['status' => MembershipStatus::Suspended]));

    $this->actingAs($member)->get(route('dashboard', $organization))->assertNotFound();
    $this->actingAs($member)->get(route('users.index', $organization))->assertNotFound();
});

// --- Switching organizations ------------------------------------------------

it('lists only organizations where both membership and organization are active', function () {
    $user = User::factory()->inOrganization(Organization::factory()->create(['name' => 'Alpha']))->create();
    $alpha = $user->currentOrganization;
    Organization::factory()->create(['name' => 'Beta'])->addMember($user, SystemRole::Learner);
    Organization::factory()->create(['name' => 'Gamma'])->addMember($user, SystemRole::Learner, MembershipStatus::Suspended);
    Organization::factory()->suspended()->create(['name' => 'Delta'])->addMember($user, SystemRole::Learner);

    $this->actingAs($user)
        ->get(route('dashboard', $alpha))
        ->assertInertia(fn (Assert $page) => $page
            ->where('organizations.0.name', 'Alpha')
            ->where('organizations.1.name', 'Beta')
            ->count('organizations', 2)
            ->where('currentOrganization.slug', $alpha->slug)
            ->missing('currentOrganization.id'));
});

it('switches by opening the other organization, which becomes the one used last', function () {
    $user = User::factory()->inOrganization()->create();
    $first = $user->currentOrganization;
    $second = Organization::factory()->create();
    $second->addMember($user, SystemRole::Learner);

    $this->actingAs($user)
        ->get(route('dashboard', $second))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('currentOrganization.slug', $second->slug));

    expect($user->fresh()->current_organization_id)->toBe($second->id)
        ->and($first->id)->not->toBe($second->id);
});

// --- Landing after sign-in --------------------------------------------------

it('lands in the organization used last', function () {
    $user = User::factory()->inOrganization()->create();
    $other = Organization::factory()->create(['name' => 'Aaa First By Name']);
    $other->addMember($user, SystemRole::Learner);
    $user->rememberOrganization($user->currentOrganization);
    $last = $user->currentOrganization;

    $this->post(route('login.store'), ['mobile' => $user->mobile, 'password' => 'password'])
        ->assertRedirect("/{$last->slug}/dashboard");
});

it('lands in the first active organization by name when the last one is no longer available', function () {
    $user = User::factory()->inOrganization()->create();
    $last = $user->currentOrganization;
    $fallback = Organization::factory()->create(['name' => 'Zeta Institute']);
    $fallback->addMember($user, SystemRole::Learner);
    withinOrganization($last, fn () => Membership::query()->where('user_id', $user->id)->update(['status' => MembershipStatus::Suspended]));

    $this->post(route('login.store'), ['mobile' => $user->mobile, 'password' => 'password'])
        ->assertRedirect("/{$fallback->slug}/dashboard");
});

it('shows the no-organization page, with no organization data, to a person without an active membership', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['mobile' => $user->mobile, 'password' => 'password'])
        ->assertRedirect(route('no-organization', absolute: false));

    $this->actingAs($user)
        ->get(route('no-organization'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('no-organization')
            ->where('currentOrganization', null)
            ->where('organizations', []));
});

it('sends a member away from the no-organization page to their organization', function () {
    $user = User::factory()->inOrganization()->create();

    $this->actingAs($user)
        ->get(route('no-organization'))
        ->assertRedirect(route('dashboard', $user->currentOrganization));
});

// --- Organization settings page --------------------------------------------

it('shows the settings page with public identifiers only', function () {
    $owner = User::factory()->inOrganization()->create();
    $organization = $owner->currentOrganization;

    $this->actingAs($owner)
        ->get(route('organization.settings.edit', $organization))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/settings')
            ->where('organization', ['publicId' => $organization->public_id, 'name' => $organization->name, 'slug' => $organization->slug])
            ->where('members.0.publicId', $owner->public_id)
            ->missing('members.0.id')
            ->where('can.update', true)
            ->where('members.0.roles.0.name', 'Owner'));
});
