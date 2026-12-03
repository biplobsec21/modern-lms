<?php

namespace Tests\Feature\Organizations;

use App\Enums\AuditAction;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\MemberRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Removing members from the organization settings page (ROL-06, ROL-13).
 * Roles are granted and revoked on the user's page; see GrantRevokeRoleTest.
 */
class OrganizationMemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_organization_memberships_can_be_removed_by_owners()
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($member, SystemRole::Learner);
        grantRole($member, $organization, SystemRole::Guardian);

        $response = $this
            ->actingAs($owner)
            ->delete(route('organization.members.destroy', [$organization, $member]));

        $response->assertRedirect(route('organization.settings.edit', $organization));

        $this->assertFalse($member->fresh()->belongsToOrganization($organization));
        // Their roles go with the membership.
        $this->assertSame([], app(MemberRoles::class)->ofUser($organization, $member));

        $entry = auditEntries($organization, AuditAction::MemberRemoved)->sole();
        $this->assertSame($owner->public_id, $entry->actor_public_id);
        $this->assertSame($member->public_id, $entry->subject_public_id);
        $this->assertSame(['roles' => ['from' => ['learner', 'guardian'], 'to' => []]], $entry->changes);
    }

    public function test_administrators_can_remove_members_holding_fewer_permissions()
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($admin, SystemRole::Administrator);
        $organization->addMember($member, SystemRole::Teacher);

        $this->actingAs($admin)
            ->delete(route('organization.members.destroy', [$organization, $member]))
            ->assertRedirect(route('organization.settings.edit', $organization));

        $this->assertFalse($member->fresh()->belongsToOrganization($organization));
    }

    public function test_members_without_the_permission_cannot_remove_anyone()
    {
        $owner = User::factory()->create();
        $teacher = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($teacher, SystemRole::Teacher);
        $organization->addMember($member, SystemRole::Learner);

        $response = $this
            ->actingAs($teacher)
            ->delete(route('organization.members.destroy', [$organization, $member]));

        $response->assertForbidden();
        $this->assertTrue($member->fresh()->belongsToOrganization($organization));
        $this->assertCount(0, auditEntries($organization, AuditAction::MemberRemoved));
    }

    public function test_an_administrator_cannot_remove_an_owner()
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($admin, SystemRole::Administrator);

        $this->actingAs($admin)
            ->delete(route('organization.members.destroy', [$organization, $owner]))
            ->assertRedirect()
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'You cannot manage someone who holds permissions you do not have.']);

        $this->assertTrue($owner->fresh()->belongsToOrganization($organization));
        $this->assertCount(0, auditEntries($organization, AuditAction::MemberRemoved));
    }

    public function test_the_last_owner_cannot_be_removed()
    {
        $owner = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);

        $response = $this
            ->actingAs($owner)
            ->delete(route('organization.members.destroy', [$organization, $owner]));

        // A business rule, not a missing permission: back with an error toast.
        $response->assertRedirect();
        $response->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'The organization needs an owner. Make someone else an owner first.']);

        $this->assertTrue($owner->fresh()->belongsToOrganization($organization));
        $this->assertCount(0, auditEntries($organization, AuditAction::MemberRemoved));
    }

    public function test_an_owner_can_remove_another_owner_while_one_remains()
    {
        $owner = User::factory()->create();
        $second = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($second, SystemRole::Owner);

        $this->actingAs($owner)
            ->delete(route('organization.members.destroy', [$organization, $second]))
            ->assertRedirect(route('organization.settings.edit', $organization));

        $this->assertFalse($second->fresh()->belongsToOrganization($organization));
        $this->assertSame($owner->id, $organization->owner()?->id);
    }

    public function test_a_removed_member_loses_access_on_the_next_request_and_lands_elsewhere()
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $organization = Organization::factory()->create();
        $other = Organization::factory()->create();

        $organization->addMember($owner, SystemRole::Owner);
        $organization->addMember($member, SystemRole::Learner);
        $other->addMember($member, SystemRole::Learner);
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
