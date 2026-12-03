<?php

namespace Tests\Feature\Organizations;

use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Notifications\Organizations\OrganizationInvitation as InvitationNotification;
use App\Support\Access\MemberRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitations_can_be_created()
    {
        Notification::fake();

        $owner = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $response = $this
            ->actingAs($owner)
            ->post(route('organization.invitations.store', $organization), [
                'email' => 'invited@example.com',
                'role' => $this->template(SystemRole::Learner)->public_id,
            ]);

        $response->assertRedirect(route('organization.settings.edit', $organization));

        $this->assertDatabaseHas('invitations', [
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'role_id' => $this->template(SystemRole::Learner)->id,
        ]);

        $invitation = withinOrganization($organization, fn () => Invitation::query()->where('email', 'invited@example.com')->sole());
        $entry = auditEntries($organization, AuditAction::InvitationCreated)->sole();
        $this->assertSame($owner->public_id, $entry->actor_public_id);
        $this->assertSame($invitation->public_id, $entry->subject_public_id);
        $this->assertSame('invited@example.com', $entry->subject_label);
        $this->assertSame(['email' => ['from' => null, 'to' => 'invited@example.com'], 'role' => ['from' => null, 'to' => 'learner']], $entry->changes);
        // Never the secret invitation code.
        $this->assertStringNotContainsString($invitation->code, json_encode($entry->getAttributes()));
    }

    public function test_invitation_email_for_existing_users_uses_login_route()
    {
        $owner = User::factory()->create();
        $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => $invitedUser->email,
            'invited_by' => $owner->id,
        ]);

        $mail = (new InvitationNotification($invitation))->toMail($invitedUser);

        $this->assertSame(route('login', ['invitation' => $invitation->code]), $mail->actionUrl);
        $this->assertStringContainsString('dashboard', implode(' ', $mail->introLines));
    }

    public function test_invitation_email_for_unknown_users_uses_login_route()
    {
        $owner = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'unknown@example.com',
            'invited_by' => $owner->id,
        ]);

        $mail = (new InvitationNotification($invitation))->toMail((object) []);

        $this->assertSame(route('login', ['invitation' => $invitation->code]), $mail->actionUrl);
        $this->assertStringContainsString('log in', strtolower(implode(' ', $mail->introLines)));
    }

    public function test_invitations_can_be_created_by_admins()
    {
        Notification::fake();

        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($admin, SystemRole::Administrator);

        $response = $this
            ->actingAs($admin)
            ->post(route('organization.invitations.store', $organization), [
                'email' => 'invited@example.com',
                'role' => $this->template(SystemRole::Learner)->public_id,
            ]);

        $response->assertRedirect(route('organization.settings.edit', $organization));
    }

    public function test_existing_organization_memberships_cannot_be_invited()
    {
        Notification::fake();

        $owner = User::factory()->create();
        $member = User::factory()->create(['email' => 'member@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($member, SystemRole::Learner);

        $response = $this
            ->actingAs($owner)
            ->post(route('organization.invitations.store', $organization), [
                'email' => 'member@example.com',
                'role' => $this->template(SystemRole::Learner)->public_id,
            ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_duplicate_invitations_cannot_be_created()
    {
        Notification::fake();

        $owner = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->addMember($owner, SystemRole::Owner);

        Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($owner)
            ->post(route('organization.invitations.store', $organization), [
                'email' => 'invited@example.com',
                'role' => $this->template(SystemRole::Learner)->public_id,
            ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_invitations_cannot_be_created_by_members()
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($member, SystemRole::Learner);

        $response = $this
            ->actingAs($member)
            ->post(route('organization.invitations.store', $organization), [
                'email' => 'invited@example.com',
                'role' => $this->template(SystemRole::Learner)->public_id,
            ]);

        $response->assertForbidden();

        $this->assertCount(0, auditEntries($organization));
    }

    public function test_invitations_can_be_cancelled_by_owners()
    {
        $owner = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($owner)
            ->delete(route('organization.invitations.destroy', [$organization, $invitation]));

        $response->assertRedirect(route('organization.settings.edit', $organization));

        $this->assertDatabaseMissing('invitations', [
            'id' => $invitation->id,
        ]);

        $entry = auditEntries($organization, AuditAction::InvitationCancelled)->sole();
        $this->assertSame($owner->public_id, $entry->actor_public_id);
        $this->assertSame($invitation->public_id, $entry->subject_public_id);
    }

    public function test_invitations_can_be_accepted()
    {
        $owner = User::factory()->create();
        $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'role_id' => $this->template(SystemRole::Teacher)->id,
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($invitedUser)
            ->post(route('invitations.accept', $invitation));

        $response->assertRedirect(route('dashboard', ['organization' => $organization->slug]));
        $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Invitation accepted.']);

        $this->assertTrue($invitedUser->fresh()->belongsToOrganization($organization));
        $this->assertNotNull($invitation->fresh()->accepted_at);
        // Accepting gives the invitation's role.
        $this->assertSame(['teacher'], array_map(fn (Role $role) => $role->name, app(MemberRoles::class)->ofUser($organization, $invitedUser)));

        $this->assertSame(
            ['invitation.accepted', 'member.joined'],
            auditEntries($organization)->pluck('action')->all(),
        );
        $joined = auditEntries($organization, AuditAction::MemberJoined)->sole();
        $this->assertSame($invitedUser->public_id, $joined->actor_public_id);
        $this->assertSame($invitedUser->public_id, $joined->subject_public_id);
        $this->assertSame(['role' => ['from' => null, 'to' => 'teacher']], $joined->changes);
    }

    public function test_invitations_can_be_declined_by_the_invited_user()
    {
        $owner = User::factory()->create();
        $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($invitedUser)
            ->delete(route('invitations.decline', $invitation));

        $response->assertRedirect(route('no-organization'));

        $this->assertDatabaseMissing('invitations', [
            'id' => $invitation->id,
        ]);

        $entry = auditEntries($organization, AuditAction::InvitationDeclined)->sole();
        $this->assertSame($invitedUser->public_id, $entry->actor_public_id);
        $this->assertSame($invitation->public_id, $entry->subject_public_id);
    }

    public function test_invitations_cannot_be_declined_by_uninvited_user()
    {
        $owner = User::factory()->create();
        $uninvitedUser = User::factory()->create(['email' => 'uninvited@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($uninvitedUser)
            ->delete(route('invitations.decline', $invitation));

        $response->assertSessionHasErrors('invitation');

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
        ]);
    }

    public function test_accepted_invitations_cannot_be_declined()
    {
        $owner = User::factory()->create();
        $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $invitation = Invitation::factory()->accepted()->create([
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($invitedUser)
            ->delete(route('invitations.decline', $invitation));

        $response->assertSessionHasErrors('invitation');

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
        ]);
    }

    public function test_invitations_cannot_be_accepted_by_uninvited_user()
    {
        $owner = User::factory()->create();
        $uninvitedUser = User::factory()->create(['email' => 'uninvited@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($uninvitedUser)
            ->post(route('invitations.accept', $invitation));

        $response->assertSessionHasErrors('invitation');

        $this->assertFalse($uninvitedUser->fresh()->belongsToOrganization($organization));

        $this->assertCount(0, auditEntries($organization));
    }

    public function test_expired_invitations_cannot_be_accepted()
    {
        $owner = User::factory()->create();
        $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $invitation = Invitation::factory()->expired()->create([
            'organization_id' => $organization->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this
            ->actingAs($invitedUser)
            ->post(route('invitations.accept', $invitation));

        $response->assertSessionHasErrors('invitation');

        $this->assertFalse($invitedUser->fresh()->belongsToOrganization($organization));
    }

    public function test_inviting_with_a_role_holding_a_permission_you_lack_is_refused()
    {
        Notification::fake();

        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($admin, SystemRole::Administrator);

        // Administrators hold every permission but managing roles.
        $roleManager = customRole($organization, 'Role manager', [Permission::ManageRoles]);

        $response = $this
            ->actingAs($admin)
            ->post(route('organization.invitations.store', $organization), [
                'email' => 'invited@example.com',
                'role' => $roleManager->public_id,
            ]);

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('invitations', ['email' => 'invited@example.com']);
        $this->assertCount(0, auditEntries($organization, AuditAction::InvitationCreated));
    }

    public function test_inviting_an_administrator_to_the_owner_role_is_refused()
    {
        Notification::fake();

        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($admin, SystemRole::Administrator);

        $this
            ->actingAs($admin)
            ->post(route('organization.invitations.store', $organization), [
                'email' => 'invited@example.com',
                'role' => $this->template(SystemRole::Owner)->public_id,
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('invitations', ['email' => 'invited@example.com']);
    }

    public function test_inviting_with_another_organization_s_role_is_not_found()
    {
        Notification::fake();

        $owner = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->addMember($owner, SystemRole::Owner);

        $other = Organization::factory()->create();
        $foreign = customRole($other, 'Foreign auditor', [Permission::ViewAudit]);

        $this
            ->actingAs($owner)
            ->post(route('organization.invitations.store', $organization), [
                'email' => 'invited@example.com',
                'role' => $foreign->public_id,
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('invitations', ['email' => 'invited@example.com']);
    }

    private function template(SystemRole $role): Role
    {
        return app(MemberRoles::class)->template($role);
    }
}
