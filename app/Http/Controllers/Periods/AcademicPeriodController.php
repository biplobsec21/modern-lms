<?php

namespace App\Http\Controllers\Periods;

use App\Actions\Periods\CreateAcademicPeriod;
use App\Actions\Periods\DeleteAcademicPeriod;
use App\Actions\Periods\UpdateAcademicPeriod;
use App\Domain\Periods\InvalidPeriodDates;
use App\Domain\Periods\PeriodNameTaken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Periods\SaveAcademicPeriodRequest;
use App\Models\AcademicPeriod;
use App\Models\Organization;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The organization's academic and training periods (ORG-03, ORG-14) on
 * Settings → Periods. {period} binds only this organization's periods.
 */
class AcademicPeriodController extends Controller
{
    public function index(Organization $organization): Response
    {
        Gate::authorize('viewAny', [AcademicPeriod::class, $organization]);

        return Inertia::render('organizations/periods/index', [
            'periods' => AcademicPeriod::query()
                ->orderByDesc('starts_on')
                ->orderBy('name')
                ->get()
                ->map(fn (AcademicPeriod $period) => [
                    'id' => $period->public_id,
                    'name' => $period->name,
                    'startsOn' => $period->starts_on->format('Y-m-d'),
                    'endsOn' => $period->ends_on->format('Y-m-d'),
                    'gradesCloseOn' => $period->grades_close_on->format('Y-m-d'),
                ])
                ->all(),
        ]);
    }

    public function store(SaveAcademicPeriodRequest $request, Organization $organization, CreateAcademicPeriod $createPeriod): RedirectResponse
    {
        Gate::authorize('create', [AcademicPeriod::class, $organization]);

        $this->withFieldErrors(fn () => $createPeriod->handle($this->actor($request), $organization, $request->toData()));

        return $this->back($organization, 'Period created.');
    }

    public function update(SaveAcademicPeriodRequest $request, Organization $organization, AcademicPeriod $period, UpdateAcademicPeriod $updatePeriod): RedirectResponse
    {
        Gate::authorize('update', [$period, $organization]);

        $this->withFieldErrors(fn () => $updatePeriod->handle($this->actor($request), $organization, $period, $request->toData()));

        return $this->back($organization, 'Period updated.');
    }

    public function destroy(Request $request, Organization $organization, AcademicPeriod $period, DeleteAcademicPeriod $deletePeriod): RedirectResponse
    {
        Gate::authorize('delete', [$period, $organization]);

        $deletePeriod->handle($this->actor($request), $organization, $period);

        return $this->back($organization, 'Period deleted.');
    }

    /**
     * Show the Action's refusals on the form field they concern.
     */
    private function withFieldErrors(Closure $save): void
    {
        try {
            $save();
        } catch (PeriodNameTaken $exception) {
            throw ValidationException::withMessages(['name' => __($exception->getMessage())]);
        } catch (InvalidPeriodDates $exception) {
            throw ValidationException::withMessages([$exception->field() => __($exception->getMessage())]);
        }
    }

    private function back(Organization $organization, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message)]);

        return to_route('organization.periods.index', ['organization' => $organization->slug]);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
