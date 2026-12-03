<?php

namespace Tests\Feature;

use App\Enums\OrganizationRole;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $user = User::factory()->inOrganization()->create();
        $organization = $user->currentOrganization;

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->inOrganization()->create();
        $organization = $user->currentOrganization;

        $response = $this
            ->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk();
    }

    public function test_dashboard_includes_pending_invitations_for_the_authenticated_user()
    {
        $owner = User::factory()->inOrganization()->create(['name' => 'Taylor Otwell']);
        $invitedUser = User::factory()->inOrganization()->create(['email' => 'invited@example.com']);
        $organization = Organization::factory()->create(['name' => 'Laravel Organization']);

        $organization->addMember($owner, OrganizationRole::Owner);

        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($invitedUser)
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('pendingInvitations', 1)
            ->where('pendingInvitations.0.code', $invitation->code)
            ->where('pendingInvitations.0.inviterName', 'Taylor Otwell')
            ->where('pendingInvitations.0.organization.name', 'Laravel Organization')
            ->where('pendingInvitations.0.organization.slug', $organization->slug)
            ->missing('pendingInvitations.0.organizationName'),
        );
    }

    public function test_dashboard_does_not_include_accepted_invitations()
    {
        $owner = User::factory()->inOrganization()->create();
        $invitedUser = User::factory()->inOrganization()->create(['email' => 'invited@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);

        Invitation::factory()->accepted()->create([
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($invitedUser)
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('pendingInvitations', 0),
        );
    }

    public function test_dashboard_excludes_expired_invitations_without_deleting_them()
    {
        $owner = User::factory()->inOrganization()->create();
        $invitedUser = User::factory()->inOrganization()->create(['email' => 'invited@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);

        $invitation = Invitation::factory()->expired()->create([
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($invitedUser)
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('pendingInvitations', 0),
        );

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
        ]);
    }

    public function test_dashboard_does_not_include_or_delete_other_users_invitations()
    {
        $owner = User::factory()->inOrganization()->create();
        $invitedUser = User::factory()->inOrganization()->create(['email' => 'invited@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);

        $invitation = Invitation::factory()->expired()->create([
            'organization_id' => $organization->id,
            'email' => 'someone@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($invitedUser)
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('pendingInvitations', 0),
        );

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
        ]);
    }
}
