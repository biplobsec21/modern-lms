<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Tenancy\ReservedSlugs;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * The console is open only to platform staff with confirmed two-factor
 * authentication (ROL-12, ACC-02, SEC-03).
 */

it('answers not found to an organization owner without a platform role', function () {
    $owner = User::factory()->inOrganization()->create();

    $this->actingAs($owner)->get(route('platform.organizations.index'))->assertNotFound();
    $this->actingAs($owner)->get('/platform')->assertNotFound();
});

it('sends a visitor who is not signed in to the sign-in page', function () {
    $this->get(route('platform.organizations.index'))->assertRedirect(route('login'));
});

it('sends platform staff without two-factor to the setup page, with no console data', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['platform_role' => 'administrator'])->save();

    $this->actingAs($admin)
        ->get(route('platform.organizations.index'))
        ->assertRedirect(route('security.edit'))
        ->assertInertiaFlash('toast.type', 'warning');
});

it('sends platform staff who turned two-factor off to the setup page', function () {
    $admin = User::factory()->platformAdministrator()->create();
    $admin->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();

    $this->actingAs($admin)->get(route('platform.support.index'))->assertRedirect(route('security.edit'));
});

it('shows the console to platform staff with two-factor', function () {
    $admin = User::factory()->platformAdministrator()->create();

    $this->actingAs($admin)->get('/platform')->assertRedirect('/platform/organizations');
    $this->actingAs($admin)
        ->get(route('platform.organizations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('platform/organizations/index'));
});

it('refuses the next request once the role is revoked', function () {
    $admin = User::factory()->platformAdministrator()->create();
    $this->actingAs($admin)->get(route('platform.organizations.index'))->assertOk();

    $admin->forceFill(['platform_role' => null])->save();

    $this->actingAs($admin)->get(route('platform.organizations.index'))->assertNotFound();
});

it('reserves the platform slug', function () {
    expect(app(ReservedSlugs::class)->contains('platform'))->toBeTrue();
});

it('shares the platform role with the pages', function () {
    $support = User::factory()->platformStaff()->create();

    $this->actingAs($support)
        ->get(route('platform.support.index'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.platformRole', 'support')->where('supportVisit', null));
});
