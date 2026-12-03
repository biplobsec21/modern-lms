<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Access\CreateRole;
use App\Actions\Access\DeleteRole;
use App\Actions\Access\UpdateRole;
use App\Data\PermissionCatalogue;
use App\Data\RoleOption;
use App\Domain\Access\RoleNameTaken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\SaveRoleRequest;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Access\MemberRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The organization's roles: system templates (read-only), custom roles and
 * the permission matrix (ROL-01, ROL-03, ROL-12). {role} binds only the
 * templates and this organization's custom roles.
 */
class RoleController extends Controller
{
    public function __construct(
        private readonly Access $access,
        private readonly MemberRoles $roles,
    ) {}

    public function index(Request $request, Organization $organization): Response
    {
        Gate::authorize('viewAny', [Role::class, $organization]);

        $canManage = Gate::allows('create', [Role::class, $organization]);

        return Inertia::render('organizations/roles/index', [
            'roles' => array_map(fn (Role $role) => [
                ...(array) RoleOption::from($role),
                'holders' => $this->roles->holders($organization, $role),
                'canEdit' => $canManage && ! $role->isSystem(),
            ], $this->roles->available($organization)),
            'can' => [
                'create' => $canManage,
                'viewMatrix' => Gate::allows('viewMatrix', [Role::class, $organization]),
            ],
        ]);
    }

    /**
     * New custom role; `?from=<role>` starts from another role's permissions.
     */
    public function create(Request $request, Organization $organization): Response
    {
        Gate::authorize('create', [Role::class, $organization]);

        $from = $request->filled('from') ? $this->roles->find($organization, $request->string('from')->toString()) : null;

        return Inertia::render('organizations/roles/create', [
            'catalogue' => PermissionCatalogue::for($this->access->permissionsIn($this->actor($request), $organization)),
            'from' => $from === null ? null : RoleOption::from($from),
        ]);
    }

    public function store(SaveRoleRequest $request, Organization $organization, CreateRole $createRole): RedirectResponse
    {
        Gate::authorize('create', [Role::class, $organization]);

        try {
            $createRole->handle($this->actor($request), $organization, $request->roleName(), $request->rolePermissions());
        } catch (RoleNameTaken $exception) {
            throw ValidationException::withMessages(['name' => __($exception->getMessage())]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role created.')]);

        return to_route('organization.roles.index', ['organization' => $organization->slug]);
    }

    public function edit(Request $request, Organization $organization, Role $role): Response
    {
        Gate::authorize('update', [$role, $organization]);

        $role->load('permissions');

        return Inertia::render('organizations/roles/edit', [
            'role' => [
                ...(array) RoleOption::from($role),
                'holders' => $this->roles->holders($organization, $role),
            ],
            'catalogue' => PermissionCatalogue::for($this->access->permissionsIn($this->actor($request), $organization)),
        ]);
    }

    public function update(SaveRoleRequest $request, Organization $organization, Role $role, UpdateRole $updateRole): RedirectResponse
    {
        Gate::authorize('update', [$role, $organization]);

        try {
            $updateRole->handle($this->actor($request), $organization, $role, $request->roleName(), $request->rolePermissions());
        } catch (RoleNameTaken $exception) {
            throw ValidationException::withMessages(['name' => __($exception->getMessage())]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        return to_route('organization.roles.index', ['organization' => $organization->slug]);
    }

    public function destroy(Request $request, Organization $organization, Role $role, DeleteRole $deleteRole): RedirectResponse
    {
        Gate::authorize('delete', [$role, $organization]);

        $deleteRole->handle($this->actor($request), $organization, $role);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role deleted.')]);

        return to_route('organization.roles.index', ['organization' => $organization->slug]);
    }

    /**
     * Every role of the organization against every permission (ROL-12).
     */
    public function matrix(Request $request, Organization $organization): Response
    {
        Gate::authorize('viewMatrix', [Role::class, $organization]);

        return Inertia::render('organizations/roles/matrix', [
            'catalogue' => PermissionCatalogue::for($this->access->permissionsIn($this->actor($request), $organization)),
            'roles' => RoleOption::list($this->roles->available($organization)),
        ]);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
