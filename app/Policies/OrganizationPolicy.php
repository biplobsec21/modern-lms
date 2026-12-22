<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;

/**
 * What a signed-in person may do with an organization they belong to.
 * Only platform administrators create organizations or change their status
 * from the web interface (ORG-01, ROL-12); nobody deletes or leaves one, and
 * administrators manage memberships. Every check asks Access: membership first, then the
 * permission (ROL-08).
 */
class OrganizationPolicy
{
    public function __construct(private readonly Access $access) {}

    public function view(User $user, Organization $organization): bool
    {
        return $user->belongsToOrganization($organization);
    }

    public function create(User $user): bool
    {
        return $user->isPlatformAdministrator();
    }

    /**
     * Suspend, reactivate or archive (ORG-01). Platform authority, never an
     * organization role.
     */
    public function changeStatus(User $user, Organization $organization): bool
    {
        return $user->isPlatformAdministrator();
    }

    public function update(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::UpdateOrganization, $organization);
    }

    /**
     * Switch the organization's optional modules on or off (ORG-11).
     */
    public function manageFeatures(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ManageFeatures, $organization);
    }

    public function removeMember(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ManageMembers, $organization);
    }

    /**
     * Suspend or reinstate a membership (ACC-07).
     */
    public function suspendMember(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ManageMembers, $organization);
    }

    public function inviteMember(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::CreateInvitation, $organization);
    }

    public function cancelInvitation(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::CancelInvitation, $organization);
    }

    /**
     * Open the organization's audit history (AUD-04).
     */
    public function viewAudit(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ViewAudit, $organization);
    }

    /**
     * Export the organization's audit history as CSV (AUD-04).
     */
    public function exportAudit(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ExportAudit, $organization);
    }

    public function delete(User $user, Organization $organization): bool
    {
        return false;
    }
}
