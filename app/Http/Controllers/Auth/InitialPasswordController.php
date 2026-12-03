<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SetInitialPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SetInitialPasswordRequest;
use App\Http\Responses\Concerns\RedirectsToCurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Fortify;

class InitialPasswordController extends Controller
{
    use RedirectsToCurrentOrganization;

    /**
     * Show the page where a user replaces their temporary password.
     */
    public function edit(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return $this->toDashboard($request);
        }

        return Inertia::render('auth/set-password', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Store the password the user chose in place of the temporary one.
     */
    public function update(SetInitialPasswordRequest $request, SetInitialPassword $setInitialPassword): RedirectResponse
    {
        // Without the flag this endpoint would change a password without
        // asking for the current one, so it does nothing.
        if (! $request->user()->must_change_password) {
            return $this->toDashboard($request);
        }

        $setInitialPassword->handle($request->user(), $request->string('password')->value());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password updated.')]);

        return $this->toDashboard($request);
    }

    private function toDashboard(Request $request): RedirectResponse
    {
        return redirect()->to($this->redirectPathForCurrentOrganization($request, Fortify::redirects('login')));
    }
}
