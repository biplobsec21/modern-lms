<?php

namespace App\Http\Controllers\Users;

use App\Actions\Users\CreateUser;
use App\Domain\Users\EmailAddressTaken;
use App\Domain\Users\MobileNumberTaken;
use App\Domain\Users\RoleAssignment;
use App\Enums\TeamPermission;
use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\StoreUserRequest;
use App\Models\Membership;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    private const int PER_PAGE = 20;

    public function __construct(private readonly RoleAssignment $roles) {}

    /**
     * List the users of the organization.
     */
    public function index(Request $request, Team $currentTeam): Response
    {
        Gate::authorize('viewAny', [User::class, $currentTeam]);

        $actor = $this->actor($request);
        $search = trim($request->string('search')->toString());

        $page = $currentTeam->members()
            ->when($search !== '', fn (Builder $query) => $this->search($query, $search))
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('users/index', [
            'users' => [
                'data' => array_map(fn (User $user): array => $this->present($user, $actor), $page->items()),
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
            'assignableRoles' => $this->assignableRoles($actor, $currentTeam),
            'can' => $this->abilities($actor, $currentTeam),
        ]);
    }

    /**
     * Show the form for creating a user.
     */
    public function create(Request $request, Team $currentTeam): Response
    {
        Gate::authorize('create', [User::class, $currentTeam]);

        $actor = $this->actor($request);

        return Inertia::render('users/create', [
            'assignableRoles' => $this->assignableRoles($actor, $currentTeam),
            'can' => $this->abilities($actor, $currentTeam),
        ]);
    }

    /**
     * Create a user in the organization.
     */
    public function store(StoreUserRequest $request, Team $currentTeam, CreateUser $createUser): RedirectResponse
    {
        try {
            $createUser->handle($request->actor(), $currentTeam, $request->toData());
        } catch (MobileNumberTaken $exception) {
            throw ValidationException::withMessages(['mobile' => __($exception->getMessage())]);
        } catch (EmailAddressTaken $exception) {
            throw ValidationException::withMessages(['email' => __($exception->getMessage())]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('users.index', ['current_team' => $currentTeam->slug]);
    }

    /**
     * Show the page for managing one user of the organization.
     */
    public function edit(Request $request, Team $currentTeam, string $user): Response
    {
        // Authorize before the lookup, so only administrators of this team
        // can tell an unknown id from a known one.
        Gate::authorize('viewAny', [User::class, $currentTeam]);

        $member = $currentTeam->members()->whereKey($user)->first();

        abort_if($member === null, 404);

        Gate::authorize('view', [$member, $currentTeam]);

        $actor = $this->actor($request);
        $actorRole = $actor->teamRole($currentTeam);
        $role = $this->membership($member)->role;
        $can = $this->abilities($actor, $currentTeam);

        $isSelf = $actor->is($member);
        $outranked = $actorRole === null || $this->roles->outranks($role, $actorRole);

        return Inertia::render('users/edit', [
            'user' => $this->present($member, $actor),
            'assignableRoles' => $this->assignableRoles($actor, $currentTeam),
            'can' => [
                ...$can,
                'updateRole' => $can['updateRole'] && ! $isSelf && ! $outranked && $role !== TeamRole::Owner,
                'resetPassword' => $can['resetPassword'] && ! $isSelf && ! $outranked,
                'updateMobile' => $can['updateMobile'] && ! $outranked && $member->first_signed_in_at === null,
            ],
        ]);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }

    /**
     * Match users by name, or by any run of digits of their mobile number.
     *
     * Numbers are stored in E.164, so a leading trunk zero ("017…") is
     * dropped before matching.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    private function search(Builder $query, string $search): Builder
    {
        $digits = ltrim((string) preg_replace('/\D+/', '', $search), '0');

        return $query->where(function (Builder $query) use ($search, $digits): void {
            $query->whereLike('users.name', '%'.$this->escapeLike($search).'%');

            if ($digits !== '') {
                $query->orWhereLike('users.mobile', '%'.$digits.'%');
            }
        });
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    /**
     * The explicit, safe set of fields a user row exposes to the page.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     mobile: string,
     *     email: string|null,
     *     role: string,
     *     role_label: string,
     *     must_change_password: bool,
     *     first_signed_in_at: string|null,
     *     created_at: string|null,
     *     is_self: bool,
     * }
     */
    private function present(User $user, User $actor): array
    {
        $role = $this->membership($user)->role;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'mobile' => $user->mobile,
            'email' => $user->email,
            'role' => $role->value,
            'role_label' => $role->label(),
            'must_change_password' => $user->must_change_password,
            'first_signed_in_at' => $user->first_signed_in_at?->toISOString(),
            'created_at' => $user->created_at?->toISOString(),
            'is_self' => $actor->is($user),
        ];
    }

    private function membership(User $member): Membership
    {
        /** @var Membership $membership */
        $membership = $member->getRelation('pivot');

        return $membership;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function assignableRoles(User $actor, Team $team): array
    {
        $role = $actor->teamRole($team);

        return array_map(
            fn (TeamRole $role): array => ['value' => $role->value, 'label' => $role->label()],
            $role === null ? [] : $this->roles->assignableBy($role),
        );
    }

    /**
     * What the signed-in user may do in this organization.
     *
     * @return array{view: bool, create: bool, updateRole: bool, resetPassword: bool, updateMobile: bool}
     */
    private function abilities(User $actor, Team $team): array
    {
        $role = $actor->teamRole($team);

        return [
            'view' => $role?->hasPermission(TeamPermission::ViewUsers) ?? false,
            'create' => $role?->hasPermission(TeamPermission::CreateUser) ?? false,
            'updateRole' => $role?->hasPermission(TeamPermission::UpdateUserRole) ?? false,
            'resetPassword' => $role?->hasPermission(TeamPermission::ResetUserPassword) ?? false,
            'updateMobile' => $role?->hasPermission(TeamPermission::UpdateUserMobile) ?? false,
        ];
    }
}
