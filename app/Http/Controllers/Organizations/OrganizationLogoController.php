<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Files\StoreUpload;
use App\Actions\Organizations\RemoveOrganizationLogo;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\SaveOrganizationLogoRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * The organization logo on Settings → Organization (ORG-09). A new logo is
 * stored as pending and replaces the current one only once its background
 * check is clean (SEC-08).
 */
class OrganizationLogoController extends Controller
{
    public function store(SaveOrganizationLogoRequest $request, Organization $organization, StoreUpload $storeUpload): RedirectResponse
    {
        try {
            $storeUpload->handle($this->actor($request), $organization, FilePurpose::OrganizationLogo, $request->logo());
        } catch (UploadRefused $refused) {
            throw ValidationException::withMessages(['logo' => $refused->translated()]);
        }

        return $this->back('Logo uploaded. It appears once it has been checked.');
    }

    public function destroy(Request $request, Organization $organization, RemoveOrganizationLogo $removeLogo): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $removeLogo->handle($this->actor($request), $organization);

        return $this->back('Logo removed.');
    }

    private function back(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message)]);

        return to_route('organization.settings.edit');
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
