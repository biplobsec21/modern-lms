<?php

namespace App\Http\Requests\Users;

use App\Domain\Users\RoleAssignment;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Base for user administration requests under `{current_team}/users`.
 *
 * The team and the targeted user always come from the route, never from the
 * request body. A targeted user who is not a member of the team is reported
 * as not found, so the existence of accounts elsewhere is not revealed.
 */
abstract class TeamUserRequest extends FormRequest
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
        $team = $this->team();

        if ($this->route('user') === null) {
            return Gate::allows($this->ability(), [User::class, $team]);
        }

        // Refuse before looking the user up, so only administrators of this
        // team can tell an unknown id from a known one.
        if (! Gate::allows('viewAny', [User::class, $team])) {
            return false;
        }

        return Gate::allows($this->ability(), [$this->target(), $team]);
    }

    public function actor(): User
    {
        $actor = $this->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }

    public function team(): Team
    {
        $team = $this->route('current_team');

        abort_if(! $team instanceof Team, 404);

        return $team;
    }

    /**
     * The targeted user, looked up among the members of the team only.
     */
    public function target(): User
    {
        if ($this->target !== null) {
            return $this->target;
        }

        $id = $this->route('user');

        $target = is_string($id)
            ? $this->team()->members()->whereKey($id)->first()
            : null;

        abort_if($target === null, 404);

        return $this->target = $target;
    }

    /**
     * The roles the signed-in user may assign in this team.
     *
     * @return list<TeamRole>
     */
    protected function assignableRoles(): array
    {
        $role = $this->actor()->teamRole($this->team());

        return $role === null ? [] : app(RoleAssignment::class)->assignableBy($role);
    }
}
