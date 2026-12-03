<?php

namespace App\Concerns;

use App\Data\OrganizationPermissions;
use App\Data\UserOrganization;
use App\Enums\OrganizationPermission;
use App\Enums\OrganizationRole;
use App\Models\Membership;
use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Membership questions about one organization at a time. Each lookup runs
 * inside that organization, so it needs no cross-organization access. Lists
 * across organizations live in App\Support\Tenancy\UserOrganizations.
 */
trait HasOrganizations
{
    /**
     * The user's memberships within the current organization (the relation
     * is organization-scoped like every tenant relation).
     *
     * @return HasMany<Membership, $this>
     */
    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'user_id');
    }

    /**
     * The organization used last: a landing hint, never an access decision.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function currentOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'current_organization_id');
    }

    /**
     * The user's active membership of the given organization, if any. Always
     * read from the database so a suspension takes effect at once (TEN-09).
     */
    public function activeMembershipIn(Organization $organization): ?Membership
    {
        return app(CurrentOrganization::class)->runAs(
            $organization,
            fn (): ?Membership => Membership::query()
                ->where('user_id', $this->id)
                ->active()
                ->first(),
        );
    }

    /**
     * Whether the user is an active member of the given organization.
     */
    public function belongsToOrganization(Organization $organization): bool
    {
        return $this->activeMembershipIn($organization) !== null;
    }

    /**
     * Record the organization as the one used last.
     */
    public function rememberOrganization(Organization $organization): void
    {
        if ($this->current_organization_id !== $organization->id) {
            $this->forceFill(['current_organization_id' => $organization->id])->save();
        }

        $this->setRelation('currentOrganization', $organization);
    }

    public function isCurrentOrganization(Organization $organization): bool
    {
        return $this->current_organization_id === $organization->id;
    }

    public function ownsOrganization(Organization $organization): bool
    {
        return $this->organizationRole($organization) === OrganizationRole::Owner;
    }

    /**
     * The user's role in the organization while the membership is active.
     */
    public function organizationRole(Organization $organization): ?OrganizationRole
    {
        return $this->activeMembershipIn($organization)?->role;
    }

    public function hasOrganizationPermission(Organization $organization, OrganizationPermission $permission): bool
    {
        return $this->organizationRole($organization)?->hasPermission($permission) ?? false;
    }

    /**
     * The organization as the pages see it: public fields only.
     */
    public function toUserOrganization(Organization $organization): UserOrganization
    {
        $role = $this->organizationRole($organization);

        return new UserOrganization(
            publicId: $organization->public_id,
            name: $organization->name,
            slug: $organization->slug,
            role: $role?->value,
            roleLabel: $role?->label(),
            isCurrent: $this->isCurrentOrganization($organization),
        );
    }

    public function toOrganizationPermissions(Organization $organization): OrganizationPermissions
    {
        $role = $this->organizationRole($organization);

        return new OrganizationPermissions(
            canUpdateOrganization: $role?->hasPermission(OrganizationPermission::UpdateOrganization) ?? false,
            canUpdateMember: $role?->hasPermission(OrganizationPermission::UpdateMember) ?? false,
            canRemoveMember: $role?->hasPermission(OrganizationPermission::RemoveMember) ?? false,
            canCreateInvitation: $role?->hasPermission(OrganizationPermission::CreateInvitation) ?? false,
            canCancelInvitation: $role?->hasPermission(OrganizationPermission::CancelInvitation) ?? false,
        );
    }
}
