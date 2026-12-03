<?php

namespace App\Rules;

use App\Models\Invitation;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidInvitation implements ValidationRule
{
    public function __construct(protected ?User $user)
    {
        //
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // An invitation for another account answers like an unknown one, so
        // the code never reveals whom it is for (SEC-16).
        if (! $value instanceof Invitation || ! $this->user instanceof User || (int) $value->invitee_id !== (int) $this->user->id) {
            $fail(__('This invitation is not for your account.'));

            return;
        }

        if ($value->isAccepted()) {
            $fail(__('This invitation has already been accepted.'));

            return;
        }

        if ($value->isExpired()) {
            $fail(__('This invitation has expired.'));

            return;
        }
    }
}
