<?php

namespace App\Http\Controllers\Courses;

use App\Actions\Courses\CreateCourse;
use App\Actions\Courses\DeleteCourse;
use App\Actions\Courses\UpdateCourse;
use App\Data\CourseDetails;
use App\Data\CourseFormOptions;
use App\Data\CourseLifecycleData;
use App\Data\CourseOutline;
use App\Data\CourseSummary;
use App\Domain\Courses\CategoryNameTaken;
use App\Domain\Courses\CircularPrerequisites;
use App\Domain\Courses\CourseCodeTaken;
use App\Domain\Courses\CourseLimitExceeded;
use App\Domain\Courses\IneligibleCourseOwner;
use App\Domain\Courses\IneligibleInstructor;
use App\Domain\Courses\InvalidCourseReference;
use App\Domain\Courses\UnknownCourseLanguage;
use App\Domain\DomainException;
use App\Domain\Editing\EditConflict;
use App\Enums\CourseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Courses\SaveCourseRequest;
use App\Models\Course;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\MemberRoles;
use App\Support\Courses\CourseSnapshot;
use App\Support\Courses\PublicationCheck;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The organization's courses (CRS-01, CRS-02; openspec: courses): the
 * staff list, a course's page, and creating, editing and deleting drafts.
 * {course} binds only this organization's courses.
 */
class CourseController extends Controller
{
    private const int PER_PAGE = 25;

    public function __construct(private readonly MemberRoles $roles) {}

    public function index(Request $request, Organization $organization): Response
    {
        Gate::authorize('viewAny', [Course::class, $organization]);

        $actor = $this->actor($request);
        $search = trim($request->string('search')->toString());
        $category = trim($request->string('category')->toString());
        $mine = $request->boolean('mine');
        $status = CourseStatus::tryFrom($request->string('status')->toString());

        $page = Course::query()
            ->with(['category', 'owner'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '\\%_').'%';

                $query->where(fn (Builder $query) => $query->whereLike('title', $like)->orWhereLike('code', $like));
            })
            ->when($category !== '', fn (Builder $query) => $query->whereHas('category', fn (Builder $query) => $query->where('public_id', $category)))
            ->when($mine, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('owner_id', $actor->id)
                ->orWhereHas('instructors', fn (Builder $query) => $query->whereKey($actor->id))))
            // "In review" means an open review, so it also finds published
            // courses whose changes are in review. Without a filter,
            // archived and retired courses stay out of the way.
            ->when($status === CourseStatus::Review, fn (Builder $query) => $query->whereNotNull('review_requested_at'))
            ->when($status !== null && $status !== CourseStatus::Review, fn (Builder $query) => $query->where('status', $status))
            ->when($status === null, fn (Builder $query) => $query->whereNotIn('status', [CourseStatus::Archived, CourseStatus::Retired]))
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        /** @var list<Course> $courses */
        $courses = $page->items();

        return Inertia::render('courses/index', [
            'courses' => [
                'data' => CourseSummary::list($courses, $organization),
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
            'filters' => ['search' => $search, 'category' => $category, 'mine' => $mine, 'status' => $status === null ? '' : $status->value],
            'statuses' => array_map(
                fn (CourseStatus $status): array => ['value' => $status->value, 'label' => (string) __($status->label())],
                CourseStatus::cases(),
            ),
            'categories' => CourseFormOptions::categories(),
            'can' => [
                'create' => Gate::allows('create', [Course::class, $organization]),
                'manageCategories' => Gate::allows('manageCategories', [Course::class, $organization]),
            ],
        ]);
    }

    public function create(Request $request, Organization $organization): Response
    {
        Gate::authorize('create', [Course::class, $organization]);

        return Inertia::render('courses/create', [
            'options' => CourseFormOptions::for($organization, $this->roles),
            'can' => [
                'assignOwner' => Gate::allows('assignOwner', [Course::class, $organization]),
                'assignInstructors' => true,
            ],
        ]);
    }

    public function store(SaveCourseRequest $request, Organization $organization, CreateCourse $createCourse): RedirectResponse
    {
        Gate::authorize('create', [Course::class, $organization]);

        $actor = $this->actor($request);
        $owner = $request->owner();

        // Naming someone else as owner is a manager's call.
        if ($owner !== null && $owner !== $actor->public_id) {
            Gate::authorize('assignOwner', [Course::class, $organization]);
        }

        $course = $this->withFieldErrors(fn (): Course => $createCourse->handle($actor, $organization, $request->toData($owner, $request->instructors())));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Course created.')]);

        return to_route('organization.courses.show', ['organization' => $organization->slug, 'course' => $course->public_id]);
    }

    public function show(Request $request, Organization $organization, Course $course): Response
    {
        Gate::authorize('view', [$course, $organization]);

        $mayCheck = Gate::allows('author', [$course, $organization]) || Gate::allows('publish', [$course, $organization]);

        return Inertia::render('courses/show', [
            'course' => CourseDetails::from($course, $organization),
            'outline' => CourseOutline::for($course),
            'lifecycle' => CourseLifecycleData::for($course, $this->actor($request), $organization),
            // What stands between the course and publication (CRS-08).
            // Asked for when a publish or submit dialog opens, so opening
            // the page does not check every lesson.
            'publication' => Inertia::optional(fn (): ?array => $mayCheck
                ? PublicationCheck::toArray(PublicationCheck::for($organization, $course, CourseSnapshot::of($course)))
                : null),
            'can' => [
                'update' => Gate::allows('update', [$course, $organization]),
                'delete' => Gate::allows('delete', [$course, $organization]),
            ],
        ]);
    }

    public function edit(Organization $organization, Course $course): Response
    {
        Gate::authorize('update', [$course, $organization]);

        return Inertia::render('courses/edit', [
            'course' => CourseDetails::from($course, $organization),
            'options' => CourseFormOptions::for($organization, $this->roles, $course),
            'can' => [
                'assignOwner' => Gate::allows('assignOwner', [Course::class, $organization]),
                'assignInstructors' => Gate::allows('assignInstructors', [$course, $organization]),
                'delete' => Gate::allows('delete', [$course, $organization]),
            ],
        ]);
    }

    public function update(SaveCourseRequest $request, Organization $organization, Course $course, UpdateCourse $updateCourse): RedirectResponse
    {
        Gate::authorize('update', [$course, $organization]);

        // An out-of-date form may also carry an owner or instructors that
        // someone has changed since. Say that it is out of date before the
        // checks below take the old values for an attempt to change them.
        // The Action checks the counter again under its lock.
        if ($request->lockVersion() !== $course->lock_version) {
            throw SaveCourseRequest::conflict(EditConflict::make());
        }

        $current = CourseDetails::from($course, $organization);

        // A different owner is a manager's call. The same owner, or none
        // named, keeps whoever owns the course now.
        $owner = $request->owner();

        if ($owner !== null && $owner !== ($current['owner']['id'] ?? null)) {
            Gate::authorize('assignOwner', [Course::class, $organization]);
        } else {
            $owner = null;
        }

        // A different set of instructors is the owner's or a manager's call.
        // Anyone else must send the set as it stands, and it is left alone.
        $instructors = $request->instructors();

        if (! Gate::allows('assignInstructors', [$course, $organization])) {
            abort_unless($this->sameSet($instructors, array_column($current['instructors'], 'id')), 403);

            $instructors = null;
        }

        $this->withFieldErrors(fn (): Course => $updateCourse->handle($this->actor($request), $organization, $course, $request->toData($owner, $instructors)));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Course updated.')]);

        return to_route('organization.courses.show', ['organization' => $organization->slug, 'course' => $course->public_id]);
    }

    public function destroy(Request $request, Organization $organization, Course $course, DeleteCourse $deleteCourse): RedirectResponse
    {
        Gate::authorize('delete', [$course, $organization]);

        // A course still in use comes back as a domain conflict with its
        // message; see DomainExceptionResponse.
        $deleteCourse->handle($this->actor($request), $organization, $course);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Course deleted.')]);

        return to_route('organization.courses.index', ['organization' => $organization->slug]);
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
        } catch (EditConflict $conflict) {
            throw SaveCourseRequest::conflict($conflict);
        } catch (CourseCodeTaken|CircularPrerequisites|IneligibleCourseOwner|IneligibleInstructor|UnknownCourseLanguage|InvalidCourseReference|CourseLimitExceeded|CategoryNameTaken $exception) {
            throw ValidationException::withMessages([self::field($exception) => __($exception->getMessage(), $exception->replacements())]);
        }
    }

    private static function field(DomainException $exception): string
    {
        return match (true) {
            $exception instanceof CourseCodeTaken => 'code',
            $exception instanceof CircularPrerequisites => 'prerequisites',
            $exception instanceof IneligibleCourseOwner => 'owner',
            $exception instanceof IneligibleInstructor => 'instructors',
            $exception instanceof UnknownCourseLanguage => 'language',
            $exception instanceof InvalidCourseReference => $exception->field(),
            default => 'title',
        };
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private function sameSet(array $a, array $b): bool
    {
        sort($a);
        sort($b);

        return $a === $b;
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
