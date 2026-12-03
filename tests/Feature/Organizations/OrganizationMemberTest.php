<?php

namespace Tests\Feature\Organizations;

use App\Enums\AuditAction;
use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationMemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_organization_member_roles_can_be_updated_by_owners()
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);
        $organization->addMember($member, OrganizationRole::Member);

        $response = $this
            ->actingAs($owner)
            ->patch(route('organization.members.update', [$organization, $member]), [
                'role' => OrganizationRole::Admin->value,
            ]);

        $response->assertRedirect(route('organization.settings.edit', $organization));

        $this->assertEquals(
            OrganizationRole::Admin->value,
            $organization->members()->where('user_id', $member->id)->first()->pivot->role->value,
        );

        $entry = auditEntries($organization, AuditAction::MemberRoleChanged)->sole();
        $this->assertSame($owner->public_id, $entry->actor_public_id);
        $this->assertSame($member->public_id, $entry->subject_public_id);
        $this->assertSame(['role' => ['from' => 'member', 'to' => 'admin']], $entry->changes);
    }

    public function test_organization_member_roles_cannot_be_updated_by_non_owners()
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);
        $organization->addMember($admin, OrganizationRole::Admin);
        $organization->addMember($member, OrganizationRole::Member);

        $response = $this
            ->actingAs($admin)
            ->patch(route('organization.members.update', [$organization, $member]), [
                'role' => OrganizationRole::Admin->value,
            ]);

        $response->assertForbidden();
        $this->assertCount(0, auditEntries($organization, AuditAction::MemberRoleChanged));
    }

    public function test_organization_memberships_can_be_removed_by_owners()
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);
        $organization->addMember($member, OrganizationRole::Member);

        $response = $this
            ->actingAs($owner)
            ->delete(route('organization.members.destroy', [$organization, $member]));

        $response->assertRedirect(route('organization.settings.edit', $organization));

        $this->assertFalse($member->fresh()->belongsToOrganization($organization));

        $entry = auditEntries($organization, AuditAction::MemberRemoved)->sole();
        $this->assertSame($owner->public_id, $entry->actor_public_id);
        $this->assertSame($member->public_id, $entry->subject_public_id);
        $this->assertSame(['role' => ['from' => 'member', 'to' => null]], $entry->changes);
    }

    public function test_organization_memberships_cannot_be_removed_by_non_owners()
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);
        $organization->addMember($admin, OrganizationRole::Admin);
        $organization->addMember($member, OrganizationRole::Member);

        $response = $this
            ->actingAs($admin)
            ->delete(route('organization.members.destroy', [$organization, $member]));

        $response->assertForbidden();
        $this->assertTrue($member->fresh()->belongsToOrganization($organization));
        $this->assertCount(0, auditEntries($organization, AuditAction::MemberRemoved));
    }

    public function test_organization_owner_cannot_be_removed()
    {
        $owner = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);

        $response = $this
            ->actingAs($owner)
            ->delete(route('organization.members.destroy', [$organization, $owner]));

        // A business rule, not a missing permission: back with an error toast.
        $response->assertRedirect();
        $response->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'The organization owner cannot be removed.']);

        $this->assertTrue($owner->fresh()->belongsToOrganization($organization));
        $this->assertCount(0, auditEntries($organization, AuditAction::MemberRemoved));
    }

    public function test_organization_member_role_cannot_be_set_to_owner()
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);
        $organization->addMember($member, OrganizationRole::Member);

        $response = $this
            ->actingAs($owner)
            ->patch(route('organization.members.update', [$organization, $member]), [
                'role' => OrganizationRole::Owner->value,
            ]);

        $response->assertSessionHasErrors('role');

        $this->assertEquals(
            OrganizationRole::Member->value,
            $organization->members()->where('user_id', $member->id)->first()->pivot->role->value,
        );
        $this->assertCount(0, auditEntries($organization, AuditAction::MemberRoleChanged));
    }

    public function test_a_removed_member_loses_access_on_the_next_request_and_lands_elsewhere()
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();
        $other = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);
        $organization->addMember($member, OrganizationRole::Member);
        $other->addMember($member, OrganizationRole::Member);
        $member->rememberOrganization($organization);

        $this
            ->actingAs($owner)
            ->delete(route('organization.members.destroy', [$organization, $member]))
            ->assertRedirect();

        $this->actingAs($member)
            ->get(route('dashboard', $organization))
            ->assertNotFound();

        $this->actingAs($member)
            ->get(route('no-organization'))
            ->assertRedirect(route('dashboard', $other));
    }
}
