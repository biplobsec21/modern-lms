<?php

declare(strict_types=1);

use App\Enums\OrganizationRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';

// The React pages are built in a later step; render without the Vite manifest.
beforeEach(fn () => $this->withoutVite());

const USER_ROW_KEYS = [
    'publicId', 'name', 'mobile', 'email', 'role', 'role_label',
    'must_change_password', 'first_signed_in_at', 'created_at', 'is_self',
];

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
            ->where('assignableRoles', [
                ['value' => 'admin', 'label' => 'Admin'],
                ['value' => 'member', 'label' => 'Member'],
            ])
            ->where('can', [
                'view' => true,
                'create' => true,
                'updateRole' => true,
                'resetPassword' => true,
                'updateMobile' => true,
            ]));

    $rows = $response->inertiaProps('users.data');

    expect(collect($rows)->pluck('publicId')->sort()->values()->all())
        ->toBe(collect([$organization['owner'], $organization['admin'], $organization['member']])->pluck('public_id')->sort()->values()->all());

    foreach ($rows as $row) {
        expect(array_keys($row))->toBe(USER_ROW_KEYS);
    }

    $self = collect($rows)->firstWhere('publicId', $organization[$actor]->public_id);

    expect($self['is_self'])->toBeTrue()
        ->and($self['role'])->toBe($actor)
        ->and($self['role_label'])->toBe(ucfirst($actor))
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
    $wanted = organizationUser($staff, OrganizationRole::Member, ['name' => 'Zubair Hossain', 'mobile' => '+8801999888777']);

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
        organizationUser($staff, OrganizationRole::Member);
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
            ->where('assignableRoles', [
                ['value' => 'admin', 'label' => 'Admin'],
                ['value' => 'member', 'label' => 'Member'],
            ])
            ->where('can.create', true));

    expect(array_keys($response->inertiaProps('can')))->toBe(['view', 'create', 'updateRole', 'resetPassword', 'updateMobile']);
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
            ->where('user.role', 'member')
            ->where('user.must_change_password', true)
            ->where('user.first_signed_in_at', null)
            ->where('user.is_self', false)
            ->has('assignableRoles', 2)
            ->where('can', [
                'view' => true,
                'create' => true,
                'updateRole' => true,
                'resetPassword' => true,
                'updateMobile' => true,
            ]));

    expect(array_keys($response->inertiaProps('user')))->toBe(USER_ROW_KEYS);

    // The owner outranks the administrator: nothing can be changed.
    $this->actingAs($admin)
        ->get(route('users.edit', ['organization' => $staff, 'user' => $owner]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/edit', false)
            ->where('can.updateRole', false)
            ->where('can.resetPassword', false)
            ->where('can.updateMobile', false));

    // Yourself: no role change and no administrator password reset.
    $this->actingAs($admin)
        ->get(route('users.edit', ['organization' => $staff, 'user' => $admin]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('user.is_self', true)
            ->where('can.updateRole', false)
            ->where('can.resetPassword', false));

    // Signed in already: the number is theirs to change.
    $member->forceFill(['first_signed_in_at' => now()])->save();

    $this->actingAs($admin)
        ->get(route('users.edit', ['organization' => $staff, 'user' => $member]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.updateMobile', false)
            ->where('can.updateRole', true)
            ->where('can.resetPassword', true));
});

it('does not require a verified email address', function () {
    ['organization' => $staff] = organizationWithStaff();
    $admin = User::factory()->withoutEmail()->create();
    $staff->addMember($admin, OrganizationRole::Admin);

    $this->actingAs($admin)->get(route('users.index', ['organization' => $staff]))->assertOk();
});
