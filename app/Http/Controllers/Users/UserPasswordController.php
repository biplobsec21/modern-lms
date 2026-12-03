<?php

namespace App\Http\Controllers\Users;

use App\Actions\Users\ResetUserPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\ResetUserPasswordRequest;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserPasswordController extends Controller
{
    /**
     * Set a new temporary password for a user of the organization.
     */
    public function update(ResetUserPasswordRequest $request, Organization $organization, ResetUserPassword $resetUserPassword): RedirectResponse
    {
        $user = $request->target();

        $resetUserPassword->handle($request->actor(), $organization, $user, $request->string('password')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Temporary password set. The user must choose a new password at next sign-in.')]);

        return to_route('users.edit', ['organization' => $organization->slug, 'user' => $user->public_id]);
    }
}
