<?php

declare(strict_types=1);

use App\Enums\MembershipStatus;
use App\Enums\SystemRole;
use App\Models\Membership;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';

// The React pages are built in a later step; render without the Vite manifest.
beforeEach(fn () => $this->withoutVite());

const USER_ROW_KEYS = [
    'publicId', 'name', 'mobile', 'email', 'status', 'roles',
    'must_change_password', 'first_signed_in_at', 'created_at', 'is_self',
];

/**
 * Template labels in SystemRole order, without owner unless the actor is one.
 *
 * @return list<string>
 */
function grantableTemplateLabels(bool $owner): array
{
    return array_values(array_map(
        fn (SystemRole $role) => $role->label(),
        array_filter(SystemRole::cases(), fn (SystemRole $role) => $owner || $role !== SystemRole::Owner),
    ));
}

it('redirects guests to the login page', function () {
    ['organization' => $staff, 'member' => $member] = organizationWithStaff();

    $this->get(route('users.index', ['organization' => $staff]))->assertRedirect(route('login'));
    $this->get(route('users.create', ['organization' => $staff]))->assertRedirect(route('login'));
    $this->get(route('users.edit', ['organization' => $staff, 'user' => $member]))->assertRedirect(route('login'));
});

it('lists the organization\'s users for an owner or administrator with explicit props only', function (string $actor) {
    $organization = organizationWithStaff();
    $staff = $organization['organization'];
    organizationWithStaff('Other Org');

    $response = $this->actingAs($organization[$actor])
        ->get(route('users.index', ['organization' => $staff]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/index', false)
            ->has('users.data', 3)
            ->where('users.meta.total', 3)
            ->where('users.meta.current_page', 1)
            ->where('filters.search', '')
            ->where('can', [
                'view' => true,
                'create' => true,
                'manageRoles' => true,
                'resetPassword' => true,
                'updateMobile' => true,
            ]));

    // Every template but owner for an administrator; the owner may also grant owner.
    expect(collect($response->inertiaProps('assignableRoles'))->pluck('name')->all())
        ->toBe(grantableTemplateLabels($actor === 'owner'));

    $rows = $response->inertiaProps('users.data');

    expect(collect($rows)->pluck('publicId')->sort()->values()->all())
        ->toBe(collect([$organization['owner'], $organization['admin'], $organization['member']])->pluck('public_id')->sort()->values()->all());

    foreach ($rows as $row) {
        expect(array_keys($row))->toBe(USER_ROW_KEYS);
    }

    $self = collect($rows)->firstWhere('publicId', $organization[$actor]->public_id);

    expect($self['is_self'])->toBeTrue()
        ->and(collect($self['roles'])->pluck('name')->all())->toBe([$actor === 'owner' ? 'Owner' : 'Administrator'])
        ->and($self['mobile'])->toBe($organization[$actor]->mobile);

    expect(array_keys($response->inertiaProps('users')))->toBe(['data', 'meta'])
        ->and(array_keys($response->inertiaProps('users.meta')))->toBe([
            'current_page', 'last_page', 'per_page', 'total', 'from', 'to', 'prev_page_url', 'next_page_url',
        ]);

    $json = json_encode($response->inertiaProps('users'));

    expect($json)->not->toContain('"password"')
        ->not->toContain('remember_token')
        ->not->toContain('two_factor');
})->with(['owner', 'admin']);

it('searches by name and by mobile number in local or international form', function (string $search) {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    $wanted = organizationUser($staff, SystemRole::Learner, ['name' => 'Zubair Hossain', 'mobile' => '+8801999888777']);

    $this->actingAs($admin)
        ->get(route('users.index', ['organization' => $staff, 'search' => $search]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/index', false)
            ->has('users.data', 1)
            ->where('users.data.0.publicId', $wanted->public_id)
            ->where('filters.search', $search));
})->with(['Zubair', 'zubair hoss', '01999888777', '+8801999888777', '999888']);

it('treats search wildcards literally', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    $this->actingAs($admin)
        ->get(route('users.index', ['organization' => $staff, 'search' => '%']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('users/index', false)->has('users.data', 0));
});

it('paginates the list', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    foreach (range(1, 20) as $i) {
        organizationUser($staff, SystemRole::Learner);
    }

    $this->actingAs($admin)
        ->get(route('users.index', ['organization' => $staff, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/index', false)
            ->has('users.data', 3)
            ->where('users.meta.total', 23)
            ->where('users.meta.per_page', 20)
            ->where('users.meta.current_page', 2)
            ->where('users.meta.last_page', 2));
});

it('refuses a member without the administrator role', function () {
    ['organization' => $staff, 'member' => $member, 'admin' => $admin] = organizationWithStaff();

    $this->actingAs($member)->get(route('users.index', ['organization' => $staff]))->assertForbidden();
    $this->actingAs($member)->get(route('users.create', ['organization' => $staff]))->assertForbidden();
    $this->actingAs($member)->get(route('users.edit', ['organization' => $staff, 'user' => $admin]))->assertForbidden();
    $this->actingAs($member)->get(route('users.edit', ['organization' => $staff, 'user' => 999999]))->assertForbidden();
});

it('answers not found for the user list of another organization and returns none of its data', function () {
    ['admin' => $admin] = organizationWithStaff();
    ['organization' => $otherOrganization, 'member' => $otherMember] = organizationWithStaff('Other Org');

    $response = $this->actingAs($admin)->get(route('users.index', ['organization' => $otherOrganization]));

    $response->assertNotFound();

    expect($response->getContent())->not->toContain($otherMember->mobile)
        ->not->toContain($otherMember->name);

    $this->actingAs($admin)->get(route('users.create', ['organization' => $otherOrganization]))->assertNotFound();
    $this->actingAs($admin)->get(route('users.edit', ['organization' => $otherOrganization, 'user' => $otherMember]))->assertNotFound();
});

it('reports a user of another organization as not found', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    ['member' => $otherMember] = organizationWithStaff('Other Org');

    $response = $this->actingAs($admin)->get(route('users.edit', ['organization' => $staff, 'user' => $otherMember]));

    $response->assertNotFound();

    expect($response->getContent())->not->toContain($otherMember->mobile)
        ->not->toContain($otherMember->name);

    // Indistinguishable from an account that does not exist at all.
    $this->actingAs($admin)->get(route('users.edit', ['organization' => $staff, 'user' => 999999]))->assertNotFound();
});

it('shows the create page with the roles the actor may assign', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    $response = $this->actingAs($admin)
        ->get(route('users.create', ['organization' => $staff]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/create', false)
            ->where('assignableRoles.0.id', roleTemplate(SystemRole::Administrator)->public_id)
            ->where('assignableRoles.0.system', true)
            ->where('can.create', true));

    expect(collect($response->inertiaProps('assignableRoles'))->pluck('name')->all())->toBe(grantableTemplateLabels(false))
        ->and(array_keys($response->inertiaProps('can')))->toBe(['view', 'create', 'manageRoles', 'resetPassword', 'updateMobile']);
});

it('shows the edit page with what the actor may do to that user', function () {
    ['organization' => $staff, 'owner' => $owner, 'admin' => $admin, 'member' => $member] = organizationWithStaff();
    $member->forceFill(['first_signed_in_at' => null, 'must_change_password' => true])->save();

    $response = $this->actingAs($admin)
        ->get(route('users.edit', ['organization' => $staff, 'user' => $member]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/edit', false)
            ->where('user.publicId', $member->public_id)
            ->where('user.mobile', $member->mobile)
            ->where('user.roles.0.name', 'Learner')
            ->where('revocableRoles', [roleTemplate(SystemRole::Learner)->public_id])
            ->where('user.must_change_password', true)
            ->where('user.first_signed_in_at', null)
            ->where('user.is_self', false)
            ->has('assignableRoles', 13)
            ->where('can', [
                'view' => true,
                'create' => true,
                'manageRoles' => true,
                'resetPassword' => true,
                'updateMobile' => true,
            ]));

    expect(array_keys($response->inertiaProps('user')))->toBe(USER_ROW_KEYS);

    // The owner holds a permission the administrator lacks: nothing can be changed.
    $this->actingAs($admin)
        ->get(route('users.edit', ['organization' => $staff, 'user' => $owner]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/edit', false)
            ->where('revocableRoles', [])
            ->where('can.manageRoles', false)
            ->where('can.resetPassword', false)
            ->where('can.updateMobile', false));

    // Yourself: not opened in user administration at all (the self rule).
    $this->actingAs($admin)
        ->get(route('users.edit', ['organization' => $staff, 'user' => $admin]))
        ->assertForbidden();

    // Signed in already: the number is theirs to change.
    $member->forceFill(['first_signed_in_at' => now()])->save();

    $this->actingAs($admin)
        ->get(route('users.edit', ['organization' => $staff, 'user' => $member]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.updateMobile', false)
            ->where('can.manageRoles', true)
            ->where('can.resetPassword', true));
});

it('does not require a verified email address', function () {
    ['organization' => $staff] = organizationWithStaff();
    $admin = User::factory()->withoutEmail()->create();
    $staff->addMember($admin, SystemRole::Administrator);

    $this->actingAs($admin)->get(route('users.index', ['organization' => $staff]))->assertOk();
});

it('lists suspended members with their status (ACC-07)', function () {
    ['organization' => $organization, 'owner' => $owner, 'admin' => $admin, 'member' => $member] = organizationWithStaff();
    Membership::query()->withoutGlobalScopes()
        ->where('organization_id', $organization->id)->where('user_id', $member->id)
        ->update(['status' => MembershipStatus::Suspended->value]);

    $rows = collect($this->actingAs($admin)
        ->get(route('users.index', ['organization' => $organization]))
        ->assertOk()
        ->inertiaProps('users.data'))->keyBy('publicId');

    expect($rows[$member->public_id]['status'])->toBe('suspended')
        ->and($rows[$owner->public_id]['status'])->toBe('active');

    $this->actingAs($admin)
        ->get(route('users.edit', ['organization' => $organization, 'user' => $member->public_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('user.status', 'suspended')
            ->where('revocableRoles', [])
            ->where('can.manageRoles', false)
            ->where('can.resetPassword', false)
            ->where('can.updateMobile', false));
});

it('hides password reset and number correction for an account shared beyond the organization (ACC-03)', function (string $how) {
    ['organization' => $organization, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($organization, SystemRole::Learner, ['first_signed_in_at' => null]);

    $page = fn () => $this->actingAs($admin)->get(route('users.edit', ['organization' => $organization, 'user' => $user]))->assertOk();

    $page()->assertInertia(fn (Assert $page) => $page
        ->where('can.resetPassword', true)
        ->where('can.updateMobile', true));

    shareBeyondOrganization($user, $how);

    $page()->assertInertia(fn (Assert $page) => $page
        ->where('can.resetPassword', false)
        ->where('can.updateMobile', false)
        // Managing roles stays: it reaches only this organization.
        ->where('can.manageRoles', true));

    // Sending the request anyway is refused.
    $this->actingAs($admin)
        ->putJson(route('users.password.update', ['organization' => $organization, 'user' => $user]), ['password' => 'New-Temp-Pass-99'])
        ->assertConflict();
})->with('accounts shared beyond the organization');
