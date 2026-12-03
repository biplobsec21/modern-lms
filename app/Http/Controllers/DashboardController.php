<?php

namespace App\Http\Controllers;

use App\Data\PendingInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('dashboard', [
            'pendingInvitations' => PendingInvitation::for($user),
        ]);
    }
}
