<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Models\Organization;
use App\Models\SupportGrant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A request for support access to one organization (PRV-16). The route has
 * already checked the platform role.
 */
class StoreSupportGrantRequest extends FormRequest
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
            'organization' => ['required', 'string', Rule::exists(Organization::class, 'public_id')],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'hours' => ['required', 'integer', 'min:1', 'max:'.SupportGrant::MAX_HOURS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hours.max' => __('The longest support access is :hours hours.', ['hours' => SupportGrant::MAX_HOURS]),
            'organization.exists' => __('Choose an organization from the list.'),
        ];
    }

    public function organization(): Organization
    {
        return Organization::query()->where('public_id', $this->string('organization')->toString())->firstOrFail();
    }

    public function reason(): string
    {
        return $this->string('reason')->squish()->toString();
    }

    public function hours(): int
    {
        return $this->integer('hours');
    }
}
