<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Invitations\AcceptInvitation;
use App\Actions\Invitations\CancelInvitation;
use App\Actions\Invitations\CreateInvitation;
use App\Actions\Invitations\DeclineInvitation;
use App\Actions\Invitations\ResendInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\CreateInvitationRequest;
use App\Http\Requests\Organizations\RespondToInvitationRequest;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class InvitationController extends Controller
{
    public function store(CreateInvitationRequest $request, Organization $organization, CreateInvitation $createInvitation): RedirectResponse
    {
        Gate::authorize('inviteMember', $organization);

        /** @var User $actor */
        $actor = $request->user();

        $createInvitation->handle(
            $actor,
            $organization,
            $request->invitee(),
            $request->role(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent.')]);

        return to_route('organization.settings.edit');
    }

    /**
     * {invitation} binds only invitations of the organization in the address.
     */
    public function destroy(Request $request, Organization $organization, Invitation $invitation, CancelInvitation $cancelInvitation): RedirectResponse
    {
        Gate::authorize('cancelInvitation', $organization);

        /** @var User $actor */
        $actor = $request->user();

        $cancelInvitation->handle($actor, $organization, $invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation cancelled.')]);

        return to_route('organization.settings.edit');
    }

    /**
     * Invitations are answered before an organization is selected, so the
     * answer runs inside the invitation's organization.
     */
    public function resend(Request $request, Organization $organization, Invitation $invitation, ResendInvitation $resendInvitation): RedirectResponse
    {
        Gate::authorize('inviteMember', $organization);

        $resendInvitation->handle($request->user(), $organization, $invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation resent.')]);

        return back();
    }

    public function accept(RespondToInvitationRequest $request, CurrentOrganization $current, AcceptInvitation $acceptInvitation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $invitation = $request->invitation();

        $organization = $current->runAs($invitation->organization, fn () => $acceptInvitation->handle($user, $invitation));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation accepted.')]);

        return redirect()->route('dashboard', ['organization' => $organization->slug]);
    }

    public function decline(RespondToInvitationRequest $request, CurrentOrganization $current, DeclineInvitation $declineInvitation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $invitation = $request->invitation();

        $current->runAs($invitation->organization, fn () => $declineInvitation->handle($user, $invitation));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation declined.')]);

        return redirect()->route('no-organization');
    }
}
