<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Actions\Support\CancelSupportGrant;
use App\Actions\Support\RequestSupportGrant;
use App\Domain\Support\SupportGrantRefused;
use App\Enums\SupportGrantState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreSupportGrantRequest;
use App\Models\SupportGrant;
use App\Models\User;
use App\Support\Platform\StaffSupportGrants;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A platform staff member's own support grants (PRV-16): request, list,
 * cancel or give up.
 */
class SupportGrantController extends Controller
{
    public function index(Request $request, StaffSupportGrants $grants): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('platform/support/index', [
            'grants' => $grants->of($user)->map(fn (SupportGrant $grant): array => $this->present($grant))->values(),
            'maxHours' => SupportGrant::MAX_HOURS,
        ]);
    }

    public function store(StoreSupportGrantRequest $request, RequestSupportGrant $requestGrant): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $organization = $request->organization();

        try {
            $requestGrant->handle($user, $organization, $request->reason(), $request->hours());
        } catch (SupportGrantRefused $exception) {
            throw ValidationException::withMessages(['organization' => __($exception->getMessage(), $exception->replacements())]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request sent. The owners of :organization have been told.', [
            'organization' => $organization->name,
        ])]);

        return to_route('platform.support.index');
    }

    public function destroy(Request $request, string $grant, StaffSupportGrants $grants, CancelSupportGrant $cancel): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $found = $grants->find($user, $grant);

        abort_if($found === null, 404);

        $cancel->handle($user, $found);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Support access closed.')]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(SupportGrant $grant): array
    {
        $state = $grant->state();
        $organization = $grant->organization;

        return [
            'publicId' => $grant->public_id,
            'organization' => [
                'name' => $organization->name,
                'slug' => $organization->slug,
                'timezone' => $organization->timezone,
            ],
            'reason' => $grant->reason,
            'hours' => $grant->duration_hours,
            'state' => $state->value,
            'stateLabel' => __($state->label()),
            'requestedAt' => $grant->requested_at->toJSON(),
            'startsAt' => $grant->starts_at?->toJSON(),
            'endsAt' => $grant->ends_at?->toJSON(),
            'endedAt' => $grant->ended_at?->toJSON(),
            'decisionNote' => $grant->decision_note,
            'canOpen' => $state === SupportGrantState::Active,
            'canCancel' => $state->isOpen(),
        ];
    }
}
