<?php

namespace App\Http\Controllers\Users;

use App\Actions\Users\CorrectUserMobile;
use App\Domain\Users\MobileNumberTaken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UpdateUserMobileRequest;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class UserMobileController extends Controller
{
    /**
     * Correct the mobile number of a user who has not signed in yet.
     */
    public function update(UpdateUserMobileRequest $request, Organization $organization, CorrectUserMobile $correctUserMobile): RedirectResponse
    {
        $user = $request->target();

        try {
            $correctUserMobile->handle($request->actor(), $organization, $user, $request->mobile());
        } catch (MobileNumberTaken $exception) {
            throw ValidationException::withMessages(['mobile' => __($exception->getMessage())]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Mobile number updated.')]);

        return to_route('users.edit', ['organization' => $organization->slug, 'user' => $user->public_id]);
    }
}
