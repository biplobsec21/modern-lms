<?php

namespace App\Http\Controllers\Organizations;

use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\UpdateOrganizationMemberRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Member role changes and removal from the organization settings page.
 * {user} only binds members of the organization in the address.
 *
 * Removal still deletes the membership row; 1.4 replaces it with suspension
 * (business rule 27) before any learning record exists.
 */
class OrganizationMemberController extends Controller
{
    public function update(UpdateOrganizationMemberRequest $request, Organization $organization, User $user): RedirectResponse
    {
        Gate::authorize('updateMember', $organization);

        $organization->memberships()
            ->where('user_id', $user->id)
            ->firstOrFail()
            ->update(['role' => OrganizationRole::from($request->validated('role'))]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member role updated.')]);

        return to_route('organization.settings.edit');
    }

    public function destroy(Organization $organization, User $user): RedirectResponse
    {
        Gate::authorize('removeMember', $organization);

        abort_if($organization->owner()?->is($user), 403, __('The organization owner cannot be removed.'));

        $organization->memberships()
            ->where('user_id', $user->id)
            ->firstOrFail()
            ->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member removed.')]);

        return to_route('organization.settings.edit');
    }
}
