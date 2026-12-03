<?php

namespace App\Http\Controllers\Users;

use App\Actions\Access\GrantRole;
use App\Actions\Access\RevokeRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\GrantUserRoleRequest;
use App\Http\Requests\Users\RevokeUserRoleRequest;
use App\Models\Organization;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Grant and revoke a member's roles (ROL-09). The rules live in GrantRole
 * and RevokeRole.
 */
class UserRoleController extends Controller
{
    public function store(GrantUserRoleRequest $request, Organization $organization, GrantRole $grantRole): RedirectResponse
    {
        $user = $request->target();

        $grantRole->handle($request->actor(), $organization, $user, $request->role());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role granted.')]);

        return to_route('users.edit', ['organization' => $organization->slug, 'user' => $user->public_id]);
    }

    public function destroy(RevokeUserRoleRequest $request, Organization $organization, string $user, Role $role, RevokeRole $revokeRole): RedirectResponse
    {
        $target = $request->target();

        $revokeRole->handle($request->actor(), $organization, $target, $role);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role revoked.')]);

        return to_route('users.edit', ['organization' => $organization->slug, 'user' => $target->public_id]);
    }
}
