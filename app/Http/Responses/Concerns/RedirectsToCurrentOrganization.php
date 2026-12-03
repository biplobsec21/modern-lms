<?php

namespace App\Http\Responses\Concerns;

use App\Support\Tenancy\UserOrganizations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Where a person lands after signing in: the organization used last when the
 * membership is still active, otherwise the first active one by name,
 * otherwise the platform console for platform staff (ROL-12), otherwise the
 * no-organization page.
 */
trait RedirectsToCurrentOrganization
{
    protected function redirectPathForCurrentOrganization(Request $request, string $redirect): string
    {
        $user = $request->user();

        abort_if(! $user, 403);

        $organization = app(UserOrganizations::class)->landingFor($user);

        if ($organization === null) {
            return $user->isPlatformStaff()
                ? route('platform.home', absolute: false)
                : route('no-organization', absolute: false);
        }

        URL::defaults(['organization' => $organization->slug]);

        return "/{$organization->slug}{$redirect}";
    }
}
