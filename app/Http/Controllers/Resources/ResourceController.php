<?php

namespace App\Http\Controllers\Resources;

use App\Actions\Resources\AddResource;
use App\Actions\Resources\ArchiveResource;
use App\Actions\Resources\DeleteResource;
use App\Actions\Resources\RestoreResource;
use App\Actions\Resources\UpdateResource;
use App\Data\ResourceDetails;
use App\Data\ResourceFormOptions;
use App\Data\ResourceList;
use App\Domain\Editing\EditConflict;
use App\Domain\Files\UploadRefused;
use App\Domain\Resources\InvalidResource;
use App\Domain\Resources\ResourceArchived;
use App\Enums\ResourceAvailability;
use App\Enums\ResourceKind;
use App\Enums\ResourceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Resources\SaveResourceRequest;
use App\Models\LibraryResource;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The resource library (RES-01 to RES-06, RES-10). Every route sits inside
 * an organization: ResolveOrganization has already checked active
 * membership, and {resource} binds only within it. The policy decides who;
 * the rules are the Actions'.
 */
class ResourceController extends Controller
{
    private const int PER_PAGE = 25;

    public function index(Request $request, Organization $organization): Response
    {
        Gate::authorize('viewAny', [LibraryResource::class, $organization]);

        $actor = $this->actor($request);
        $search = trim($request->string('search')->toString());
        $type = ResourceType::tryFrom($request->string('type')->toString());
        $language = trim($request->string('language')->toString());
        $tag = trim($request->string('tag')->toString());
        $availability = ResourceAvailability::tryFrom($request->string('availability')->toString());
        $mine = $request->boolean('mine');

        $page = LibraryResource::query()
            ->with(['currentVersion.file'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '\\%_').'%';

                $query->where(fn (Builder $query) => $query
                    ->whereLike('title', $like)
                    ->orWhereLike('author', $like)
                    ->orWhereHas('currentVersion', fn (Builder $query) => $query->whereLike('identifier', $like)));
            })
            ->when($type !== null, fn (Builder $query) => $query->where('type', $type))
            ->when($language !== '', fn (Builder $query) => $query->where('language', $language))
            ->when($tag !== '', fn (Builder $query) => $query->whereHas('tags', fn (Builder $query) => $query->where('tags.name', $tag)))
            ->when($mine, fn (Builder $query) => $query->where('added_by', $actor->id))
            // Without a filter, archived resources stay out of the way.
            ->availability($availability)
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        /** @var list<LibraryResource> $resources */
        $resources = $page->items();

        return Inertia::render('resources/index', [
            'resources' => [
                'data' => ResourceList::rows($resources),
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
            'filters' => [
                'search' => $search,
                'type' => $type === null ? '' : $type->value,
                'language' => $language,
                'tag' => $tag,
                'availability' => $availability === null ? '' : $availability->value,
                'mine' => $mine,
            ],
            'options' => ResourceList::options(),
            'can' => ['create' => Gate::allows('create', [LibraryResource::class, $organization])],
        ]);
    }

    public function create(Request $request, Organization $organization): Response
    {
        Gate::authorize('create', [LibraryResource::class, $organization]);

        return Inertia::render('resources/create', [
            'kind' => (ResourceKind::tryFrom($request->string('kind')->toString()) ?? ResourceKind::File)->value,
            'options' => ResourceFormOptions::all(),
        ]);
    }

    public function store(SaveResourceRequest $request, Organization $organization, AddResource $addResource): RedirectResponse
    {
        Gate::authorize('create', [LibraryResource::class, $organization]);

        $resource = $this->withFieldErrors(fn (): LibraryResource => $addResource->handle(
            $this->actor($request), $organization, $request->kind(), $request->toData(), $request->upload(),
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Resource added.')]);

        return $this->toResource($organization, $resource);
    }

    public function show(Organization $organization, LibraryResource $resource): Response
    {
        Gate::authorize('view', [$resource, $organization]);

        $mayChange = Gate::allows('update', [$resource, $organization]);

        return Inertia::render('resources/show', [
            'resource' => ResourceDetails::from($resource, $organization),
            'can' => [
                // One of the people who may change this resource: they are
                // told why a file was refused.
                'change' => $mayChange,
                // An archived resource is kept as it is until it is restored.
                'update' => $mayChange && ! $resource->isArchived(),
                'supersede' => $mayChange && ! $resource->isArchived(),
                'archive' => $mayChange && ! $resource->isArchived(),
                'restore' => $mayChange && $resource->isArchived(),
                'delete' => Gate::allows('delete', [$resource, $organization]),
            ],
        ]);
    }

    public function edit(Organization $organization, LibraryResource $resource): Response|RedirectResponse
    {
        Gate::authorize('update', [$resource, $organization]);

        if ($resource->isArchived()) {
            return $this->refuseArchived($organization, $resource);
        }

        return Inertia::render('resources/edit', [
            'resource' => ResourceDetails::from($resource, $organization),
            'options' => ResourceFormOptions::all(),
        ]);
    }

    public function update(SaveResourceRequest $request, Organization $organization, LibraryResource $resource, UpdateResource $updateResource): RedirectResponse
    {
        Gate::authorize('update', [$resource, $organization]);

        try {
            $this->withFieldErrors(fn (): LibraryResource => $updateResource->handle($this->actor($request), $organization, $resource, $request->toData()));
        } catch (ResourceArchived) {
            return $this->refuseArchived($organization, $resource);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Resource updated.')]);

        return $this->toResource($organization, $resource);
    }

    public function archive(Request $request, Organization $organization, LibraryResource $resource, ArchiveResource $archiveResource): RedirectResponse
    {
        Gate::authorize('archive', [$resource, $organization]);

        $archiveResource->handle($this->actor($request), $organization, $resource);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Resource archived.')]);

        return $this->toResource($organization, $resource);
    }

    public function restore(Request $request, Organization $organization, LibraryResource $resource, RestoreResource $restoreResource): RedirectResponse
    {
        Gate::authorize('restore', [$resource, $organization]);

        $restoreResource->handle($this->actor($request), $organization, $resource);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Resource restored.')]);

        return $this->toResource($organization, $resource);
    }

    public function destroy(Request $request, Organization $organization, LibraryResource $resource, DeleteResource $deleteResource): RedirectResponse
    {
        Gate::authorize('delete', [$resource, $organization]);

        $deleteResource->handle($this->actor($request), $organization, $resource);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Resource deleted.')]);

        return to_route('organization.resources.index', ['organization' => $organization->slug]);
    }

    /**
     * Run a save and turn what it refuses into field errors.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $save
     * @return TReturn
     */
    public static function withFieldErrors(callable $save): mixed
    {
        try {
            return $save();
        } catch (EditConflict $conflict) {
            throw SaveResourceRequest::conflict($conflict);
        } catch (UploadRefused $refused) {
            throw ValidationException::withMessages(['file' => $refused->translated()]);
        } catch (InvalidResource $invalid) {
            throw ValidationException::withMessages([$invalid->field() => __($invalid->getMessage(), $invalid->replacements())]);
        }
    }

    public static function refuseArchived(Organization $organization, LibraryResource $resource): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => __(ResourceArchived::make()->getMessage())]);

        return to_route('organization.resources.show', ['organization' => $organization->slug, 'resource' => $resource->public_id]);
    }

    private function toResource(Organization $organization, LibraryResource $resource): RedirectResponse
    {
        return to_route('organization.resources.show', ['organization' => $organization->slug, 'resource' => $resource->public_id]);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
