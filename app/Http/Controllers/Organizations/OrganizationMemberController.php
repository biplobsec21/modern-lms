<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Organizations\RemoveMember;
use App\Actions\Users\ChangeUserRole;
use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\UpdateOrganizationMemberRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Member role changes and removal from the organization settings page.
 * {user} only binds members of the organization in the address; the rules
 * live in ChangeUserRole and RemoveMember.
 */
class OrganizationMemberController extends Controller
{
    public function update(UpdateOrganizationMemberRequest $request, Organization $organization, User $user, ChangeUserRole $changeUserRole): RedirectResponse
    {
        Gate::authorize('updateMember', $organization);

        /** @var User $actor */
        $actor = $request->user();

        $changeUserRole->handle($actor, $organization, $user, OrganizationRole::from($request->validated('role')));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member role updated.')]);

        return to_route('organization.settings.edit');
    }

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
