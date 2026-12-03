<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Organizations\UpdateOrganizationProfile;
use App\Data\RoleOption;
use App\Domain\Files\FilePurpose;
use App\Enums\MembershipStatus;
use App\Enums\ScanState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\SaveOrganizationRequest;
use App\Models\Invitation;
use App\Models\MediaFile;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Guard;
use App\Support\Access\MemberRoles;
use App\Support\Files\FileUrls;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings of the organization in the address. Organizations are created and
 * archived by operators, not here (ORG-01).
 */
class OrganizationController extends Controller
{
    public function __construct(
        private readonly MemberRoles $roles,
        private readonly Guard $guard,
        private readonly FileUrls $fileUrls,
    ) {}

    public function edit(Request $request, Organization $organization): Response
    {
        Gate::authorize('view', $organization);

        /** @var User $actor */
        $actor = $request->user();
        $members = $organization->members()->orderBy('name')->get();
        $roles = $this->roles->of($organization, array_values(array_map(fn (User $member) => $member->id, $members->all())));
        $canRemove = Gate::allows('removeMember', $organization);
        $canSuspend = Gate::allows('suspendMember', $organization);

        return Inertia::render('organizations/settings', [
            'organization' => [
                'publicId' => $organization->public_id,
                'name' => $organization->name,
                'slug' => $organization->slug,
            ],
            // The full profile, for the profile form (ORG-02). Status is shown
            // only: operators change it.
            'profile' => [
                'name' => $organization->name,
                'contactEmail' => $organization->contact_email,
                'contactPhone' => $organization->contact_phone,
                'contactAddress' => $organization->contact_address,
                'timezone' => $organization->timezone,
                'locale' => $organization->locale,
                'status' => $organization->status->value,
                'logo' => $this->logo($organization),
            ],
            // The newest logo upload not yet in use, while it is checked or
            // after it was refused (ORG-09, SEC-08).
            'logoUpload' => fn () => Gate::allows('update', $organization) ? $this->logoUpload() : null,
            'timezones' => DateTimeZone::listIdentifiers(),
            'locales' => collect(config()->array('lms.locales'))
                ->map(fn (string $label, string $code) => ['value' => $code, 'label' => $label])
                ->values(),
            'members' => $members->map(fn (User $member) => [
                'publicId' => $member->public_id,
                'name' => $member->name,
                'email' => $member->email,
                'roles' => RoleOption::list($roles[$member->id] ?? [], withPermissions: false),
                'status' => Membership::statusOf($member)->value,
                ...$this->memberActions($actor, $organization, $member, $canRemove, $canSuspend),
            ]),
            'invitations' => $organization->invitations()
                ->whereNull('accepted_at')
                ->with('role')
                ->latest()
                ->get()
                // Named by public id: the secret code reaches only the invitee (SEC-16).
                ->map(fn (Invitation $invitation) => [
                    'publicId' => $invitation->public_id,
                    'mobile' => $invitation->mobile,
                    'role' => $invitation->role === null ? null : RoleOption::from($invitation->role, withPermissions: false),
                    'createdAt' => $invitation->created_at?->toISOString(),
                    'expiresAt' => $invitation->expires_at?->toISOString(),
                    'expired' => $invitation->isExpired(),
                ]),
            'can' => [
                'update' => Gate::allows('update', $organization),
                'inviteMember' => Gate::allows('inviteMember', $organization),
                'cancelInvitation' => Gate::allows('cancelInvitation', $organization),
                'removeMember' => $canRemove,
                'suspendMember' => $canSuspend,
            ],
            'availableRoles' => RoleOption::list($this->roles->grantableBy($actor, $organization), withPermissions: false),
        ]);
    }

    public function update(SaveOrganizationRequest $request, Organization $organization, UpdateOrganizationProfile $updateProfile): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $organization = $updateProfile->handle($actor, $organization, $request->toData());

        // The next page is shown in the language just saved, so the toast is too.
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organization updated.', locale: $organization->locale)]);

        return to_route('organization.settings.edit');
    }

    /**
     * @return array{url: string, name: string}|null
     */
    private function logo(Organization $organization): ?array
    {
        $logo = $organization->logoFile;

        return $logo !== null && $logo->hasPassedCheck()
            ? ['url' => $this->fileUrls->download($organization, $logo), 'name' => $logo->original_name]
            : null;
    }

    /**
     * @return array{state: string, name: string}|null
     */
    private function logoUpload(): ?array
    {
        $upload = MediaFile::query()
            ->where('purpose', FilePurpose::OrganizationLogo)
            ->where('created_at', '>=', now()->subDay())
            ->orderByDesc('id')
            ->first();

        if ($upload === null || $upload->attached_at !== null) {
            return null;
        }

        return [
            // A clean upload is in use a moment later; until then it is still being checked.
            'state' => $upload->scan_state === ScanState::Clean ? ScanState::Pending->value : $upload->scan_state->value,
            'name' => $upload->original_name,
        ];
    }

    /**
     * What the actor may do to this member, with the same rules the actions
     * enforce (ROL-06, ROL-13, ACC-07).
     *
     * @return array{canRemove: bool, canSuspend: bool, canReinstate: bool}
     */
    private function memberActions(User $actor, Organization $organization, User $member, bool $canRemove, bool $canSuspend): array
    {
        $manageable = ($canRemove || $canSuspend) && $this->guard->canManageMembership($actor, $organization, $member);
        $active = Membership::statusOf($member) === MembershipStatus::Active;

        return [
            'canRemove' => $canRemove && $manageable,
            'canSuspend' => $canSuspend && $manageable && $active,
            'canReinstate' => $canSuspend && $manageable && ! $active,
        ];
    }
}
