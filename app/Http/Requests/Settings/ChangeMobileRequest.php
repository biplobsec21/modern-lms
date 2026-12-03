<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Domain\Account\MobileChangeRejected;
use App\Domain\Identity\MobileNumber;
use App\Domain\Users\MobileNumberTaken;
use App\Models\User;
use App\Rules\Mobile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ChangeMobileRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => $this->currentPasswordRules(),
            'mobile' => ['bail', 'required', 'string', 'max:30', new Mobile, $this->usableMobile()],
        ];
    }

    public function mobile(): MobileNumber
    {
        return MobileNumber::parse($this->string('mobile')->toString(), config()->string('lms.phone_region'));
    }

    /**
     * The same rules are enforced by the RequestMobileChange action; checking
     * them here gives the user a field error.
     *
     * @return Closure(string, mixed, Closure(string): mixed): void
     */
    private function usableMobile(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $mobile = Mobile::normalize($value);

            if ($mobile === null) {
                return;
            }

            if ($mobile === $this->user()->mobile) {
                $fail(__(MobileChangeRejected::sameAsCurrentNumber()->getMessage()));

                return;
            }

            if (User::query()->where('mobile', $mobile)->whereKeyNot($this->user()->id)->exists()) {
                $fail(__(MobileNumberTaken::byAnotherAccount()->getMessage()));
            }
        };
    }
}
