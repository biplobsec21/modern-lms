<?php

namespace App\Http\Controllers\Programs;

use App\Actions\Programs\CreateProgram;
use App\Actions\Programs\DeleteProgram;
use App\Actions\Programs\UpdateProgram;
use App\Data\ProgramDetails;
use App\Domain\Programs\IneligibleProgramOwner;
use App\Domain\Programs\InvalidProgramComposition;
use App\Domain\Programs\InvalidProgramOutcome;
use App\Domain\Programs\ProgramCodeTaken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Programs\SaveProgramRequest;
use App\Models\Organization;
use App\Models\Program;
use App\Models\User;
use App\Support\Access\MemberRoles;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The organization's programs (CRS-03; openspec: programs): the list, a
 * program's page, and creating, editing and deleting drafts. {program}
 * binds only this organization's programs.
 */
class ProgramController extends Controller
{
    private const int PER_PAGE = 25;

    public function __construct(private readonly MemberRoles $roles) {}

    public function index(Request $request, Organization $organization): Response
    {
        Gate::authorize('viewAny', [Program::class, $organization]);

        $search = trim($request->string('search')->toString());

        $page = Program::query()
            ->with('owner')
            ->withCount('courseLinks')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '\\%_').'%';

                $query->where(fn (Builder $query) => $query->whereLike('title', $like)->orWhereLike('code', $like));
            })
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        /** @var list<Program> $programs */
        $programs = $page->items();

        return Inertia::render('programs/index', [
            'programs' => [
                'data' => ProgramDetails::list($programs, $organization),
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
            'filters' => ['search' => $search],
            'can' => ['create' => Gate::allows('create', [Program::class, $organization])],
        ]);
    }

    public function create(Organization $organization): Response
    {
        Gate::authorize('create', [Program::class, $organization]);

        return Inertia::render('programs/create', [
            'options' => ProgramDetails::formOptions($organization, $this->roles),
        ]);
    }

    public function store(SaveProgramRequest $request, Organization $organization, CreateProgram $createProgram): RedirectResponse
    {
        Gate::authorize('create', [Program::class, $organization]);

        $program = $this->withFieldErrors(fn (): Program => $createProgram->handle($this->actor($request), $organization, $request->toData()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Program created.')]);

        return to_route('organization.programs.show', ['organization' => $organization->slug, 'program' => $program->public_id]);
    }

    public function show(Organization $organization, Program $program): Response
    {
        Gate::authorize('view', [$program, $organization]);

        return Inertia::render('programs/show', [
            'program' => ProgramDetails::from($program, $organization),
            'can' => [
                'update' => Gate::allows('update', [$program, $organization]),
                'delete' => Gate::allows('delete', [$program, $organization]),
            ],
        ]);
    }

    public function edit(Organization $organization, Program $program): Response
    {
        Gate::authorize('update', [$program, $organization]);

        return Inertia::render('programs/edit', [
            'program' => ProgramDetails::from($program, $organization),
            'options' => ProgramDetails::formOptions($organization, $this->roles),
            'can' => ['delete' => Gate::allows('delete', [$program, $organization])],
        ]);
    }

    public function update(SaveProgramRequest $request, Organization $organization, Program $program, UpdateProgram $updateProgram): RedirectResponse
    {
        Gate::authorize('update', [$program, $organization]);

        $this->withFieldErrors(fn (): Program => $updateProgram->handle($this->actor($request), $organization, $program, $request->toData()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Program updated.')]);

        return to_route('organization.programs.show', ['organization' => $organization->slug, 'program' => $program->public_id]);
    }

    public function destroy(Request $request, Organization $organization, Program $program, DeleteProgram $deleteProgram): RedirectResponse
    {
        Gate::authorize('delete', [$program, $organization]);

        $deleteProgram->handle($this->actor($request), $organization, $program);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Program deleted.')]);

        return to_route('organization.programs.index', ['organization' => $organization->slug]);
    }

    /**
     * Show the Action's refusals on the form field they concern.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $save
     * @return TReturn
     */
    private function withFieldErrors(Closure $save): mixed
    {
        try {
            return $save();
        } catch (ProgramCodeTaken $exception) {
            throw ValidationException::withMessages(['code' => __($exception->getMessage())]);
        } catch (IneligibleProgramOwner $exception) {
            throw ValidationException::withMessages(['owner' => __($exception->getMessage())]);
        } catch (InvalidProgramOutcome $exception) {
            throw ValidationException::withMessages(['outcomes' => __($exception->getMessage())]);
        } catch (InvalidProgramComposition $exception) {
            throw ValidationException::withMessages([$exception->field() => __($exception->getMessage(), $exception->replacements())]);
        }
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
