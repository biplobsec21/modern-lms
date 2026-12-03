<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Organizations\ReinstateMember;
use App\Actions\Organizations\RemoveMember;
use App\Actions\Organizations\SuspendMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\SuspendMemberRequest;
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

    public function suspend(SuspendMemberRequest $request, Organization $organization, User $user, SuspendMember $suspendMember): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $suspendMember->handle($actor, $organization, $user, $request->reason());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member suspended.')]);

        return back();
    }

    public function reinstate(Request $request, Organization $organization, User $user, ReinstateMember $reinstateMember): RedirectResponse
    {
        Gate::authorize('suspendMember', $organization);

        /** @var User $actor */
        $actor = $request->user();

        $reinstateMember->handle($actor, $organization, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member reinstated.')]);

        return back();
    }
}
