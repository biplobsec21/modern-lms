<?php

namespace App\Http\Requests\Users;

use App\Domain\Identity\MobileNumber;
use App\Models\User;
use App\Rules\Mobile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateUserMobileRequest extends OrganizationUserRequest
{
    protected function ability(): string
    {
        return 'updateMobile';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mobile' => ['bail', 'required', 'string', 'max:30', new Mobile, $this->unusedMobile()],
        ];
    }

    public function mobile(): MobileNumber
    {
        return MobileNumber::parse($this->string('mobile')->toString(), config()->string('lms.phone_region'));
    }

    /**
     * The number, in its stored form, must not belong to another account.
     *
     * @return Closure(string, mixed, Closure(string): mixed): void
     */
    private function unusedMobile(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $mobile = Mobile::normalize($value);

            if ($mobile !== null && User::query()->where('mobile', $mobile)->whereKeyNot($this->target()->id)->exists()) {
                $fail(__('This mobile number already belongs to an account.'));
            }
        };
    }
}
