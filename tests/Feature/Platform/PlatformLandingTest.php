<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;

/*
 * Platform staff without an organization land on the console (ROL-12), and a
 * support view is never where anyone lands.
 */

it('sends platform staff without two-factor to the console, which asks for two-factor first', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['platform_role' => 'administrator'])->save();

    $this->post(route('login.store'), ['mobile' => $admin->mobile, 'password' => 'password'])
        ->assertRedirect('/platform');

    $this->get('/platform')->assertRedirect(route('security.edit'));
});

it('sends platform staff to the console after the two-factor challenge', function () {
    $support = User::factory()->platformStaff()->create();

    $this->post(route('login.store'), ['mobile' => $support->mobile, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect('/platform');
});

it('sends platform staff from the no-organization page to the console', function () {
    $support = User::factory()->platformStaff()->create();

    $this->actingAs($support)->get(route('no-organization'))->assertRedirect(route('platform.home'));
});

it('still shows the no-organization page to people without a platform role', function () {
    $this->actingAs(User::factory()->create())->get(route('no-organization'))->assertOk();
});

it('sends platform staff who are members to their organization', function () {
    $organization = Organization::factory()->create();
    $staff = User::factory()->create();
    $staff->forceFill(['platform_role' => 'support'])->save();
    $organization->addMember($staff, SystemRole::Teacher);

    $this->post(route('login.store'), ['mobile' => $staff->mobile, 'password' => 'password'])
        ->assertRedirect("/{$organization->slug}/dashboard");
});

it('does not land on an organization opened through a support grant', function () {
    $organization = Organization::factory()->create();
    $support = User::factory()->platformStaff()->create();
    SupportGrant::factory()->active()->create(['organization_id' => $organization->id, 'requested_by' => $support->id]);

    $this->actingAs($support)->get("/{$organization->slug}/dashboard")->assertOk();

    expect($support->refresh()->current_organization_id)->toBeNull();

    auth()->logout();

    $this->post(route('login.store'), ['mobile' => $support->mobile, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect('/platform');
});
