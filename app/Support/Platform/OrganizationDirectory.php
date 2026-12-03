<?php

declare(strict_types=1);

namespace App\Support\Platform;

use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The organization list of the platform console (ORG-01).
 *
 * A named cross-organization read: it counts active owners and members of
 * every organization and returns only what the console may show (name,
 * slug, public id, status, counts, dates), never a member's name or any
 * data inside an organization (ROL-12, TEN-04).
 */
final class OrganizationDirectory
{
    public const PER_PAGE = 25;

    /**
     * @return LengthAwarePaginator<int, Organization>
     */
    public function page(string $search = '', ?OrganizationStatus $status = null): LengthAwarePaginator
    {
        return Tenancy::acrossOrganizations(fn (): LengthAwarePaginator => Organization::query()
            ->select(['id', 'public_id', 'name', 'slug', 'status', 'status_changed_at', 'created_at'])
            ->selectSub($this->activeMembers(), 'active_members_count')
            ->selectSub($this->activeOwners(), 'active_owners_count')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(fn (Builder $inner) => $inner->where('name', 'like', $like)->orWhere('slug', 'like', $like));
            })
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status?->value))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString());
    }

    private function activeMembers(): QueryBuilder
    {
        return DB::table('organization_memberships')
            ->selectRaw('count(*)')
            ->whereColumn('organization_memberships.organization_id', 'organizations.id')
            ->where('organization_memberships.status', MembershipStatus::Active->value);
    }

    private function activeOwners(): QueryBuilder
    {
        $owner = Role::query()->system()->where('name', SystemRole::Owner->value)->value('id');

        return DB::table('model_has_roles')
            ->selectRaw('count(*)')
            ->join('organization_memberships', function ($join): void {
                $join->on('organization_memberships.user_id', '=', 'model_has_roles.model_id')
                    ->on('organization_memberships.organization_id', '=', 'model_has_roles.organization_id');
            })
            ->whereColumn('model_has_roles.organization_id', 'organizations.id')
            ->where('model_has_roles.model_type', (new User)->getMorphClass())
            ->where('model_has_roles.role_id', $owner)
            ->where('organization_memberships.status', MembershipStatus::Active->value);
    }
}
