<?php

namespace Tests\Feature\Organizations;

use App\Enums\OrganizationRole;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneExpiredInvitationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_invitations_are_deleted_by_the_scheduled_cleanup(): void
    {
        $this->travelTo(now()->startOfDay());

        $owner = User::factory()->create();
        $organization = Organization::factory()->create();

        $organization->addMember($owner, OrganizationRole::Owner);

        $expiredInvitation = Invitation::factory()->expired()->create([
            'organization_id' => $organization->id,
            'invited_by' => $owner->id,
        ]);

        $unexpiredInvitation = Invitation::factory()->expiresIn(1)->create([
            'organization_id' => $organization->id,
            'invited_by' => $owner->id,
        ]);

        $invitationWithoutExpiration = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'invited_by' => $owner->id,
        ]);

        $this->artisan('schedule:run')->assertSuccessful();

        $this->assertDatabaseMissing('invitations', [
            'id' => $expiredInvitation->id,
        ]);

        $this->assertDatabaseHas('invitations', [
            'id' => $unexpiredInvitation->id,
        ]);

        $this->assertDatabaseHas('invitations', [
            'id' => $invitationWithoutExpiration->id,
        ]);
    }
}
