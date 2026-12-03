<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Support\Tenancy\InvitationCodes;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, InvitationCodes $invitations): Response
    {
        $pendingInvitations = $invitations->pendingFor($request->user())
            ->map(fn (Invitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'organization' => [
                    'name' => $invitation->organization->name,
                    'slug' => $invitation->organization->slug,
                ],
            ]);

        return Inertia::render('dashboard', [
            'pendingInvitations' => $pendingInvitations,
        ]);
    }
}
