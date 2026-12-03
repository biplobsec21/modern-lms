<?php

namespace App\Http\Requests\Organizations;

use App\Actions\Organizations\OrganizationProfileData;
use App\Domain\Organizations\ContactPhone;
use App\Models\Organization;
use App\Rules\OrganizationName;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveOrganizationRequest extends FormRequest
{
    /**
     * Authorize before validating, so nobody without the permission learns
     * anything from validation errors.
     */
    public function authorize(): bool
    {
        $organization = $this->route('organization');

        return $organization instanceof Organization && Gate::allows('update', $organization);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new OrganizationName],
            'contact_email' => ['nullable', 'string', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30', $this->validPhone()],
            'contact_address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['required', 'string', 'timezone:all'],
            'locale' => ['required', 'string', Rule::in(array_keys(config()->array('lms.locales')))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'timezone.timezone' => __('Choose a time zone from the list.'),
            'locale.in' => __('Choose a language from the list.'),
        ];
    }

    public function toData(): OrganizationProfileData
    {
        return new OrganizationProfileData(
            name: $this->string('name')->toString(),
            contactEmail: $this->filled('contact_email') ? $this->string('contact_email')->toString() : null,
            contactPhone: $this->filled('contact_phone') ? $this->string('contact_phone')->toString() : null,
            contactAddress: $this->filled('contact_address') ? $this->string('contact_address')->toString() : null,
            timezone: $this->string('timezone')->toString(),
            locale: $this->string('locale')->toString(),
        );
    }

    /**
     * @return Closure(string, mixed, Closure(string): mixed): void
     */
    private function validPhone(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value !== null && trim((string) $value) !== '' && ContactPhone::normalize($value, config()->string('lms.phone_region')) === null) {
                $fail(__('Enter a valid phone number.'));
            }
        };
    }
}
