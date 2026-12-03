<?php

namespace App\Http\Requests\Auth;

use App\Concerns\PasswordValidationRules;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class SetInitialPasswordRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // An account that is not waiting for a first password has nothing to
        // submit here; the controller sends it to the dashboard.
        if (! $this->user()->must_change_password) {
            return [];
        }

        return [
            'password' => [
                ...$this->passwordRules(),
                // The same rule is enforced by the SetInitialPassword action;
                // checking it here gives the user a field error.
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && Hash::check($value, $this->user()->password)) {
                        $fail(__('Choose a password that is different from your temporary password.'));
                    }
                },
            ],
        ];
    }
}
