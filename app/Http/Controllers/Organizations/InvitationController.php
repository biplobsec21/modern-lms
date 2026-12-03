<?php

namespace App\Http\Controllers\Organizations;

use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\CreateInvitationRequest;
use App\Http\Requests\Organizations\RespondToInvitationRequest;
use App\Models\Invitation;
use App\Models\Organization;
use App\Notifications\Organizations\OrganizationInvitation as InvitationNotification;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

class InvitationController extends Controller
{
    public function store(CreateInvitationRequest $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('inviteMember', $organization);

        $invitation = $organization->invitations()->create([
            'email' => $request->validated('email'),
            'role' => OrganizationRole::from($request->validated('role')),
            'invited_by' => $request->user()->id,
            'expires_at' => now()->addDays(3),
        ]);

        Notification::route('mail', $invitation->email)
            ->notify(new InvitationNotification($invitation));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent.')]);

        return to_route('organization.settings.edit');
    }

    /**
     * {invitation} binds only invitations of the organization in the address.
     */
    public function destroy(Organization $organization, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('cancelInvitation', $organization);

        $invitation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation cancelled.')]);

        return to_route('organization.settings.edit');
    }

    public function accept(RespondToInvitationRequest $request, CurrentOrganization $current): RedirectResponse
    {
        $user = $request->user();
        $invitation = $request->invitation();
        $organization = $invitation->organization;

        $current->runAs($organization, fn () => DB::transaction(function () use ($user, $invitation, $organization) {
            if ($organization->memberships()->where('user_id', $user->id)->doesntExist()) {
                $organization->addMember($user, $invitation->role);
            }

            $invitation->update(['accepted_at' => now()]);
        }));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation accepted.')]);

        return redirect()->route('dashboard', ['organization' => $organization->slug]);
    }

    public function decline(RespondToInvitationRequest $request, CurrentOrganization $current): RedirectResponse
    {
        $invitation = $request->invitation();

        $current->runAs($invitation->organization, fn () => $invitation->delete());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation declined.')]);

        return redirect()->route('no-organization');
    }
}
