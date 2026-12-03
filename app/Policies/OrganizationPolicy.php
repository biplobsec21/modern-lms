<?php

namespace App\Policies;

use App\Enums\OrganizationPermission;
use App\Models\Organization;
use App\Models\User;

/**
 * What a signed-in person may do with an organization they belong to.
 * Nobody creates, deletes or leaves an organization from the web interface:
 * operators create organizations (ORG-01) and administrators manage
 * memberships.
 */
class OrganizationPolicy
{
    public function view(User $user, Organization $organization): bool
    {
        return $user->belongsToOrganization($organization);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Organization $organization): bool
    {
        return $user->hasOrganizationPermission($organization, OrganizationPermission::UpdateOrganization);
    }

    public function updateMember(User $user, Organization $organization): bool
    {
        return $user->hasOrganizationPermission($organization, OrganizationPermission::UpdateMember);
    }

    public function removeMember(User $user, Organization $organization): bool
    {
        return $user->hasOrganizationPermission($organization, OrganizationPermission::RemoveMember);
    }

    public function inviteMember(User $user, Organization $organization): bool
    {
        return $user->hasOrganizationPermission($organization, OrganizationPermission::CreateInvitation);
    }

    public function cancelInvitation(User $user, Organization $organization): bool
    {
        return $user->hasOrganizationPermission($organization, OrganizationPermission::CancelInvitation);
    }

    /**
     * Open the organization's audit history (AUD-04).
     */
    public function viewAudit(User $user, Organization $organization): bool
    {
        return $user->hasOrganizationPermission($organization, OrganizationPermission::ViewAudit);
    }

    /**
     * Export the organization's audit history as CSV (AUD-04).
     */
    public function exportAudit(User $user, Organization $organization): bool
    {
        return $user->hasOrganizationPermission($organization, OrganizationPermission::ExportAudit);
    }

    public function delete(User $user, Organization $organization): bool
    {
        return false;
    }
}
