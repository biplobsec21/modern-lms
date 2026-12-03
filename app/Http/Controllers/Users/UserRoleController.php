<?php

namespace App\Http\Controllers\Users;

use App\Actions\Users\ChangeUserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UpdateUserRoleRequest;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserRoleController extends Controller
{
    /**
     * Change the role of a user of the organization.
     */
    public function update(UpdateUserRoleRequest $request, Organization $organization, ChangeUserRole $changeUserRole): RedirectResponse
    {
        $user = $request->target();

        $changeUserRole->handle($request->actor(), $organization, $user, $request->role());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User role updated.')]);

        return to_route('users.edit', ['organization' => $organization->slug, 'user' => $user->public_id]);
    }
}
