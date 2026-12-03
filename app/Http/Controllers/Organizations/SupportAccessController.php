<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organizations;

use App\Actions\Support\ApproveSupportGrant;
use App\Actions\Support\DenySupportGrant;
use App\Actions\Support\EndSupportGrant;
use App\Enums\SupportGrantState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\DenySupportGrantRequest;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The organization's Support access page (PRV-16): every grant, past and
 * present, and the owner's decisions on them.
 */
class SupportAccessController extends Controller
{
    public const LIMIT = 100;

    public function index(Request $request, Organization $organization): Response
    {
        Gate::authorize('viewAny', [SupportGrant::class, $organization]);

        /** @var User $user */
        $user = $request->user();
        $canDecide = $user->can('decide', [SupportGrant::class, $organization]);

        $grants = SupportGrant::query()
            ->with(['requester:id,name', 'decider:id,name', 'ender:id,name'])
            ->latest('requested_at')
            ->latest('id')
            ->limit(self::LIMIT)
            ->get();

        return Inertia::render('organizations/support-access', [
            'grants' => $grants->map(fn (SupportGrant $grant): array => $this->present($grant, $user, $canDecide))->values(),
            'can' => ['decide' => $canDecide],
        ]);
    }

    public function approve(Request $request, Organization $organization, SupportGrant $supportGrant, ApproveSupportGrant $approve): RedirectResponse
    {
        Gate::authorize('decide', [SupportGrant::class, $organization]);

        /** @var User $user */
        $user = $request->user();
        $grant = $approve->handle($user, $organization, $supportGrant);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Support access approved for :hours hours.', ['hours' => $grant->duration_hours])]);

        return back();
    }

    public function deny(DenySupportGrantRequest $request, Organization $organization, SupportGrant $supportGrant, DenySupportGrant $deny): RedirectResponse
    {
        Gate::authorize('decide', [SupportGrant::class, $organization]);

        /** @var User $user */
        $user = $request->user();
        $deny->handle($user, $organization, $supportGrant, $request->note());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Support access denied.')]);

        return back();
    }

    public function end(Request $request, Organization $organization, SupportGrant $supportGrant, EndSupportGrant $end): RedirectResponse
    {
        Gate::authorize('decide', [SupportGrant::class, $organization]);

        /** @var User $user */
        $user = $request->user();
        $end->handle($user, $organization, $supportGrant);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Support access ended.')]);

        return back();
    }

    /**
     * People by name only; grants by public identifier (TEN-11).
     *
     * @return array<string, mixed>
     */
    private function present(SupportGrant $grant, User $viewer, bool $canDecide): array
    {
        $state = $grant->state();
        $own = $grant->requested_by === $viewer->id;

        return [
            'publicId' => $grant->public_id,
            'requester' => $grant->requester->name,
            'reason' => $grant->reason,
            'hours' => $grant->duration_hours,
            'state' => $state->value,
            'stateLabel' => __($state->label()),
            'requestedAt' => $grant->requested_at->toJSON(),
            'decidedBy' => $grant->decider?->name,
            'decidedAt' => $grant->decided_at?->toJSON(),
            'decisionNote' => $grant->decision_note,
            'startsAt' => $grant->starts_at?->toJSON(),
            'endsAt' => $grant->ends_at?->toJSON(),
            'endedAt' => $grant->ended_at?->toJSON(),
            'endedBy' => $grant->ender?->name,
            'endReason' => $grant->end_reason ? __($grant->end_reason->label()) : null,
            'can' => [
                'approve' => $canDecide && ! $own && $state === SupportGrantState::Pending,
                'deny' => $canDecide && ! $own && $state === SupportGrantState::Pending,
                'end' => $canDecide && $state === SupportGrantState::Active,
            ],
        ];
    }
}
