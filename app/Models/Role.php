<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Enums\SystemRole;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role as PackageRole;

/**
 * A role of spatie/laravel-permission (ROL-02, ROL-03).
 *
 * A row without an organization is a system template, shared by every
 * organization and kept in line with SystemRole by SyncPermissions. A row
 * with an organization is that organization's custom role.
 *
 * This model deliberately does not use BelongsToOrganization: its
 * fail-closed scope would hide the shared templates from the package's own
 * queries. Code that looks a role up from a request uses availableIn(), so
 * another organization's custom role is "not found"; the package filters
 * role assignments by the current organization itself.
 *
 * @property int $id
 * @property string $public_id
 * @property int|null $organization_id
 * @property string $name
 * @property string $guard_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization|null $organization
 */
class Role extends PackageRole
{
    use HasPublicId;

    /**
     * Templates and the given organization's custom roles.
     *
     * @param  Builder<Role>  $query
     */
    public function scopeAvailableIn(Builder $query, Organization $organization): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull($this->qualifyColumn('organization_id'))
            ->orWhere($this->qualifyColumn('organization_id'), $organization->id));
    }

    /**
     * @param  Builder<Role>  $query
     */
    public function scopeSystem(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('organization_id'));
    }

    public function isSystem(): bool
    {
        return $this->organization_id === null;
    }

    public function systemRole(): ?SystemRole
    {
        return $this->isSystem() ? SystemRole::tryFrom($this->name) : null;
    }

    /**
     * The English label of a template (a translation key), or the custom role's name.
     */
    public function label(): string
    {
        return $this->systemRole()?->label() ?? $this->name;
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Roles are bound from addresses only under /{organization}/, and only
     * the templates and that organization's custom roles; with no
     * organization selected the binding fails closed (TEN-04, TEN-05).
     *
     * @param  Builder<static>|Relation<static, *, *>  $query
     * @return Builder<static>|Relation<static, *, *>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        $organization = app(CurrentOrganization::class)->getOrNull();

        $query = parent::resolveRouteBindingQuery($query, $value, $field);

        return $organization === null
            ? $query->whereRaw('1 = 0')
            : $query->where(fn ($query) => $query
                ->whereNull($this->qualifyColumn('organization_id'))
                ->orWhere($this->qualifyColumn('organization_id'), $organization->id));
    }
}
