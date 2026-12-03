<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Domain\Identity\MobileNumber;
use App\Models\User;
use App\Rules\Mobile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * A new organization with its first owner, from the platform console
 * (ORG-01). The route has already checked the platform administrator role.
 */
class StoreOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'organization_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['bail', 'required', 'string', 'max:30', new Mobile, $this->unusedMobile()],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => __('This email address already belongs to an account.'),
        ];
    }

    public function organizationName(): string
    {
        return $this->string('organization_name')->squish()->toString();
    }

    public function ownerName(): string
    {
        return $this->string('name')->squish()->toString();
    }

    public function mobile(): MobileNumber
    {
        return MobileNumber::parse($this->string('mobile')->toString(), config()->string('lms.phone_region'));
    }

    public function email(): ?string
    {
        return $this->filled('email') ? $this->string('email')->toString() : null;
    }

    /**
     * The owner account is always new, as with lms:create-admin.
     *
     * @return Closure(string, mixed, Closure(string): mixed): void
     */
    private function unusedMobile(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $mobile = Mobile::normalize($value);

            if ($mobile !== null && User::query()->where('mobile', $mobile)->exists()) {
                $fail(__('This mobile number already belongs to an account.'));
            }
        };
    }
}
