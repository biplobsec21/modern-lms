<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Actions\Organizations\ChangeOrganizationStatus;
use App\Actions\Users\CreateOrganizationOwner;
use App\Domain\Organizations\InvalidOrganizationName;
use App\Domain\Organizations\StatusChangeRefused;
use App\Domain\Users\EmailAddressTaken;
use App\Domain\Users\MobileNumberTaken;
use App\Enums\OrganizationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreOrganizationRequest;
use App\Http\Requests\Platform\UpdateOrganizationStatusRequest;
use App\Models\Organization;
use App\Models\User;
use App\Support\Platform\OrganizationDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The console's organizations: list, create, change status (ORG-01). Rules
 * live in the Actions; this only reads input and shapes page data.
 */
class OrganizationController extends Controller
{
    public function index(Request $request, OrganizationDirectory $directory): Response
    {
        $search = trim($request->string('search')->toString());
        $status = OrganizationStatus::tryFrom($request->string('status')->toString());
        $page = $directory->page($search, $status);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('platform/organizations/index', [
            'organizations' => [
                'data' => array_map(fn (Organization $organization): array => $this->present($organization), $page->items()),
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                    'from' => $page->firstItem(),
                    'to' => $page->lastItem(),
                    'prev_page_url' => $page->previousPageUrl(),
                    'next_page_url' => $page->nextPageUrl(),
                ],
            ],
            'filters' => ['search' => $search, 'status' => $status?->value],
            'statuses' => array_map(fn (OrganizationStatus $case): array => [
                'value' => $case->value,
                'label' => __($case->label()),
            ], OrganizationStatus::cases()),
            'can' => [
                'create' => $user->can('create', Organization::class),
                'changeStatus' => $user->isPlatformAdministrator(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('platform/organizations/create');
    }

    public function store(StoreOrganizationRequest $request, CreateOrganizationOwner $createOrganizationOwner): RedirectResponse
    {
        try {
            $owner = $createOrganizationOwner->handle(
                $request->ownerName(),
                $request->mobile(),
                $request->organizationName(),
                $request->string('password')->toString(),
                $request->email(),
            );
        } catch (InvalidOrganizationName $exception) {
            throw ValidationException::withMessages(['organization_name' => __($exception->getMessage(), $exception->replacements())]);
        } catch (MobileNumberTaken $exception) {
            throw ValidationException::withMessages(['mobile' => __($exception->getMessage(), $exception->replacements())]);
        } catch (EmailAddressTaken $exception) {
            throw ValidationException::withMessages(['email' => __($exception->getMessage(), $exception->replacements())]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':organization created. :owner must choose a password at first sign-in.', [
            'organization' => $owner->currentOrganization?->name,
            'owner' => $owner->name,
        ])]);

        return to_route('platform.organizations.index');
    }

    public function updateStatus(UpdateOrganizationStatusRequest $request, Organization $organization, ChangeOrganizationStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $organization);

        /** @var User $user */
        $user = $request->user();

        try {
            $organization = $changeStatus->handle($user, $organization, $request->status(), $request->reason());
        } catch (StatusChangeRefused $exception) {
            throw ValidationException::withMessages(['status' => __($exception->getMessage(), $exception->replacements())]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':organization is now :status.', [
            'organization' => $organization->name,
            'status' => mb_strtolower(__($organization->status->label())),
        ])]);

        return back();
    }

    /**
     * Only what the console may show: no member names, no data inside the
     * organization, no numeric id (ROL-12, TEN-11).
     *
     * @return array<string, mixed>
     */
    private function present(Organization $organization): array
    {
        return [
            'publicId' => $organization->public_id,
            'name' => $organization->name,
            'slug' => $organization->slug,
            'status' => $organization->status->value,
            'statusLabel' => __($organization->status->label()),
            'statusChangedAt' => $organization->status_changed_at?->toJSON(),
            'activeOwners' => (int) $organization->getAttribute('active_owners_count'),
            'activeMembers' => (int) $organization->getAttribute('active_members_count'),
            'createdAt' => $organization->created_at?->toJSON(),
        ];
    }
}
