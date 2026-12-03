<?php

namespace App\Http\Requests\Users;

use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Rules\GrantableRole;
use App\Support\Access\MemberRoles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Base for user administration requests under `{organization}/users`.
 *
 * The organization and the targeted user always come from the route, never from the
 * request body. A targeted user who is not a member of the organization is reported
 * as not found, so the existence of accounts elsewhere is not revealed.
 */
abstract class OrganizationUserRequest extends FormRequest
{
    /**
     * The policy ability that guards this request.
     */
    abstract protected function ability(): string;

    private ?User $target = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $organization = $this->organization();

        if ($this->route('user') === null) {
            return Gate::allows($this->ability(), [User::class, $organization]);
        }

        // Refuse before looking the user up, so only administrators of this
        // organization can tell an unknown id from a known one.
        if (! Gate::allows('viewAny', [User::class, $organization])) {
            return false;
        }

        return Gate::allows($this->ability(), [$this->target(), $organization]);
    }

    public function actor(): User
    {
        $actor = $this->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }

    public function organization(): Organization
    {
        $organization = $this->route('organization');

        abort_if(! $organization instanceof Organization, 404);

        return $organization;
    }

    /**
     * The targeted user, looked up among the members of the organization only.
     */
    public function target(): User
    {
        if ($this->target !== null) {
            return $this->target;
        }

        $id = $this->route('user');

        $target = is_string($id)
            ? $this->organization()->members()->where('users.public_id', $id)->first()
            : null;

        abort_if($target === null, 404);

        return $this->target = $target;
    }

    /**
     * Validates a role public id the signed-in user may grant here.
     */
    protected function grantableRole(): GrantableRole
    {
        return new GrantableRole($this->actor(), $this->organization());
    }

    /**
     * The role named by the validated `role` field.
     */
    public function role(): Role
    {
        $role = app(MemberRoles::class)->find($this->organization(), (string) $this->validated('role'));

        abort_if($role === null, 404);

        return $role;
    }
}
