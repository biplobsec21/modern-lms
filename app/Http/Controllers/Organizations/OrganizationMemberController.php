<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Organizations\RemoveMember;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Member removal from the organization settings page. {user} only binds
 * members of the organization in the address; the rules live in
 * RemoveMember. Roles are granted and revoked from the user's page.
 */
class OrganizationMemberController extends Controller
{
    public function destroy(Request $request, Organization $organization, User $user, RemoveMember $removeMember): RedirectResponse
    {
        Gate::authorize('removeMember', $organization);

        /** @var User $actor */
        $actor = $request->user();

        $removeMember->handle($actor, $organization, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member removed.')]);

        return to_route('organization.settings.edit');
    }
}
