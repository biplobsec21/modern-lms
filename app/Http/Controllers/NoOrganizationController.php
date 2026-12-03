<?php

namespace App\Http\Controllers;

use App\Data\PendingInvitation;
use App\Models\User;
use App\Support\Tenancy\UserOrganizations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Shown to a signed-in person who is not an active member of any active
 * organization. It carries no organization data.
 */
class NoOrganizationController extends Controller
{
    public function __invoke(Request $request, UserOrganizations $organizations): Response|RedirectResponse
    {
        $landing = $organizations->landingFor($request->user());

        if ($landing !== null) {
            return redirect()->route('dashboard', ['organization' => $landing->slug]);
        }

        /** @var User $user */
        $user = $request->user();

        // Platform staff without an organization work from the console (ROL-12).
        if ($user->isPlatformStaff()) {
            return redirect()->route('platform.home');
        }

        return Inertia::render('no-organization', [
            'pendingInvitations' => PendingInvitation::for($user),
        ]);
    }
}
