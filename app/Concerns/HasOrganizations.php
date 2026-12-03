<?php

namespace App\Concerns;

use App\Data\UserOrganization;
use App\Models\MediaFile;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Role;
use App\Support\Access\Access;
use App\Support\Access\MemberRoles;
use App\Support\Files\FileUrls;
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
        return app(Access::class)->isOwner($this, $organization);
    }

    /**
     * The organization as the pages see it: public fields only, with the
     * roles the person holds there (template labels translated).
     */
    public function toUserOrganization(Organization $organization): UserOrganization
    {
        $roles = $this->activeMembershipIn($organization) === null
            ? []
            : app(MemberRoles::class)->ofUser($organization, $this);

        return new UserOrganization(
            publicId: $organization->public_id,
            name: $organization->name,
            slug: $organization->slug,
            roles: array_map(fn (Role $role) => ['name' => $role->name, 'label' => $role->isSystem() ? __($role->label()) : $role->label(), 'system' => $role->isSystem()], $roles),
            timezone: $organization->timezone,
            locale: $organization->locale,
            isCurrent: $this->isCurrentOrganization($organization),
            logoUrl: $this->logoUrlOf($organization),
        );
    }

    /**
     * A signed link to the organization's logo, for its active members only
     * (ORG-09). The logo is read inside its own organization, so the switcher
     * can show every organization's logo whichever one is selected.
     */
    private function logoUrlOf(Organization $organization): ?string
    {
        if ($organization->logo_media_file_id === null || $this->activeMembershipIn($organization) === null) {
            return null;
        }

        $logo = $organization->relationLoaded('logoFile')
            ? $organization->logoFile
            : app(CurrentOrganization::class)->runAs($organization, fn (): ?MediaFile => $organization->logoFile);

        return $logo !== null && $logo->hasPassedCheck() ? app(FileUrls::class)->download($organization, $logo) : null;
    }
}
