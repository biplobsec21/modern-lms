<?php

namespace App\Http\Controllers\Users;

use App\Actions\Users\ChangeUserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UpdateUserRoleRequest;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserRoleController extends Controller
{
    /**
     * Change the role of a user of the organization.
     */
    public function update(UpdateUserRoleRequest $request, Team $currentTeam, ChangeUserRole $changeUserRole): RedirectResponse
    {
        $user = $request->target();

        $changeUserRole->handle($request->actor(), $currentTeam, $user, $request->role());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User role updated.')]);

        return to_route('users.edit', ['current_team' => $currentTeam->slug, 'user' => $user->id]);
    }
}
