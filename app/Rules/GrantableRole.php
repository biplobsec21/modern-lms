<?php

namespace App\Rules;

use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\MemberRoles;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A role public id the actor may grant in the organization (ROL-06).
 *
 * A role that is neither a template nor one of this organization's custom
 * roles answers "not found", so other organizations' roles stay hidden
 * (TEN-05). The Action checks the same rules again in its transaction.
 */
class GrantableRole implements ValidationRule
{
    public function __construct(
        protected User $actor,
        protected Organization $organization,
    ) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $roles = app(MemberRoles::class);
        $role = is_string($value) ? $roles->find($this->organization, $value) : null;

        abort_if($role === null, 404);

        $grantable = array_map(fn (Role $role) => $role->id, $roles->grantableBy($this->actor, $this->organization));

        if (! in_array($role->id, $grantable, true)) {
            $fail(__('Choose a role you are allowed to assign.'));
        }
    }
}
