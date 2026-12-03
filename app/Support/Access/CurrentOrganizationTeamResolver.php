<?php

declare(strict_types=1);

namespace App\Support\Access;

use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

/**
 * Gives spatie/laravel-permission the tenancy kernel's current organization
 * as its "team" (ROL-08, TEN-03).
 *
 * The package builds this resolver once per process with `new` and keeps it,
 * while CurrentOrganization is scoped to one request or job, so the
 * organization is looked up on every call. Outside an organization the
 * package sees no team: global roles only, no assignments, nothing granted.
 *
 * Switching organization goes through CurrentOrganization::runAs(); setting a
 * team here directly would create a second, hand-maintained notion of the
 * current organization, so it is refused.
 */
final class CurrentOrganizationTeamResolver implements PermissionsTeamResolver
{
    public function getPermissionsTeamId(): ?int
    {
        return app(CurrentOrganization::class)->getOrNull()?->id;
    }

    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        // The package resets the team to null between Octane requests; the
        // scoped CurrentOrganization already starts empty, so nothing to do.
        if ($id === null) {
            return;
        }

        throw new LogicException('Select the organization with CurrentOrganization::runAs() instead of setPermissionsTeamId().');
    }
}
