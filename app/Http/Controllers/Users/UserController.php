<?php

namespace App\Http\Controllers\Users;

use App\Actions\Users\CreateUser;
use App\Data\RoleOption;
use App\Domain\Users\EmailAddressTaken;
use App\Domain\Users\MobileNumberTaken;
use App\Enums\MembershipStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\StoreUserRequest;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Access\Guard;
use App\Support\Access\MemberRoles;
use App\Support\Tenancy\AccountOwnership;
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

    public function __construct(
        private readonly Access $access,
        private readonly Guard $guard,
        private readonly MemberRoles $roles,
        private readonly AccountOwnership $ownership,
    ) {}

    /**
     * List the users of the organization.
     */
    public function index(Request $request, Organization $organization): Response
    {
        Gate::authorize('viewAny', [User::class, $organization]);

        $actor = $this->actor($request);
        $search = trim($request->string('search')->toString());

        $page = $organization->members()
            ->when($search !== '', fn (Builder $query) => $this->search($query, $search))
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        /** @var list<User> $members */
        $members = $page->items();
        $roles = $this->roles->of($organization, array_map(fn (User $user) => $user->id, $members));

        return Inertia::render('users/index', [
            'users' => [
                'data' => array_map(fn (User $user): array => $this->present($user, $actor, $roles[$user->id] ?? []), $members),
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
            'assignableRoles' => $this->assignableRoles($actor, $organization),
            'can' => $this->abilities($actor, $organization),
        ]);
    }

    /**
     * Show the form for creating a user.
     */
    public function create(Request $request, Organization $organization): Response
    {
        Gate::authorize('create', [User::class, $organization]);

        $actor = $this->actor($request);

        return Inertia::render('users/create', [
            'assignableRoles' => $this->assignableRoles($actor, $organization),
            'can' => $this->abilities($actor, $organization),
        ]);
    }

    /**
     * Create a user in the organization.
     */
    public function store(StoreUserRequest $request, Organization $organization, CreateUser $createUser): RedirectResponse
    {
        try {
            $createUser->handle($request->actor(), $organization, $request->toData());
        } catch (MobileNumberTaken $exception) {
            $request->offerInvitation();

            throw ValidationException::withMessages(['mobile' => __($exception->getMessage())]);
        } catch (EmailAddressTaken $exception) {
            throw ValidationException::withMessages(['email' => __($exception->getMessage())]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('users.index', ['organization' => $organization->slug]);
    }

    /**
     * Show the page for managing one user of the organization.
     */
    public function edit(Request $request, Organization $organization, string $user): Response
    {
        // Authorize before the lookup, so only administrators of this organization
        // can tell an unknown id from a known one.
        Gate::authorize('viewAny', [User::class, $organization]);

        $member = $organization->members()->where('users.public_id', $user)->first();

        abort_if($member === null, 404);

        Gate::authorize('view', [$member, $organization]);

        $actor = $this->actor($request);
        $can = $this->abilities($actor, $organization);
        $held = $this->roles->ofUser($organization, $member);

        // Never your own account, never someone holding a permission you lack
        // (ROL-06), and nothing while suspended: reinstate first (ACC-07).
        $manageable = Membership::statusOf($member) === MembershipStatus::Active
            && $this->guard->canManage($actor, $organization, $member);
        $isOwner = $this->access->isOwner($actor, $organization);

        // Password and number reach beyond this organization, so they also
        // need an account that is this organization's alone (ACC-03).
        $recoverable = $manageable && $this->ownership->isSoleTo($member, $organization);

        return Inertia::render('users/edit', [
            'user' => $this->present($member, $actor, $held),
            'assignableRoles' => $this->assignableRoles($actor, $organization),
            'revocableRoles' => $manageable && $can['manageRoles']
                ? array_values(array_map(fn (Role $role) => $role->public_id, array_filter($held, fn (Role $role) => ! Guard::isOwnerRole($role) || $isOwner)))
                : [],
            'can' => [
                ...$can,
                'manageRoles' => $can['manageRoles'] && $manageable,
                'resetPassword' => $can['resetPassword'] && $recoverable,
                'updateMobile' => $can['updateMobile'] && $recoverable && $member->first_signed_in_at === null,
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
     * @param  list<Role>  $roles  the roles the user holds here
     * @return array{
     *     publicId: string,
     *     name: string,
     *     mobile: string,
     *     email: string|null,
     *     status: string,
     *     roles: list<RoleOption>,
     *     must_change_password: bool,
     *     first_signed_in_at: string|null,
     *     created_at: string|null,
     *     is_self: bool,
     * }
     */
    private function present(User $user, User $actor, array $roles): array
    {
        return [
            'publicId' => $user->public_id,
            'name' => $user->name,
            'mobile' => $user->mobile,
            'email' => $user->email,
            'status' => Membership::statusOf($user)->value,
            'roles' => RoleOption::list($roles, withPermissions: false),
            'must_change_password' => $user->must_change_password,
            'first_signed_in_at' => $user->first_signed_in_at?->toISOString(),
            'created_at' => $user->created_at?->toISOString(),
            'is_self' => $actor->is($user),
        ];
    }

    /**
     * The roles the signed-in user may grant here (ROL-06).
     *
     * @return list<RoleOption>
     */
    private function assignableRoles(User $actor, Organization $organization): array
    {
        return RoleOption::list($this->roles->grantableBy($actor, $organization));
    }

    /**
     * What the signed-in user may do in this organization.
     *
     * @return array{view: bool, create: bool, manageRoles: bool, resetPassword: bool, updateMobile: bool}
     */
    private function abilities(User $actor, Organization $organization): array
    {
        return [
            'view' => $this->access->allows($actor, Permission::ViewUsers, $organization),
            'create' => $this->access->allows($actor, Permission::CreateUser, $organization),
            'manageRoles' => $this->access->allows($actor, Permission::ManageRoleAssignments, $organization),
            'resetPassword' => $this->access->allows($actor, Permission::ResetUserPassword, $organization),
            'updateMobile' => $this->access->allows($actor, Permission::UpdateUserMobile, $organization),
        ];
    }
}
