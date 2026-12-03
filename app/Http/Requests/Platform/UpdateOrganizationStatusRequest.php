<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Enums\OrganizationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Suspend, reactivate or archive an organization (ORG-01). Suspending and
 * archiving need a reason.
 */
class UpdateOrganizationStatusRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::enum(OrganizationStatus::class)],
            'reason' => [
                Rule::requiredIf(fn (): bool => $this->input('status') !== OrganizationStatus::Active->value),
                'nullable', 'string', 'min:3', 'max:1000',
            ],
        ];
    }

    public function status(): OrganizationStatus
    {
        return OrganizationStatus::from($this->string('status')->toString());
    }

    public function reason(): ?string
    {
        $reason = $this->string('reason')->squish()->toString();

        return $reason === '' ? null : $reason;
    }
}
