<?php

declare(strict_types=1);

namespace App\Http\Requests\Organizations;

use App\Enums\AuditAction;
use App\Enums\AuditActionGroup;
use App\Models\Organization;
use App\Support\Audit\AuditFilters;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of the organization audit history (AUD-04). Only organization
 * actions and groups are accepted: platform events are not part of it.
 */
class AuditFilterRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'actor' => ['nullable', 'string', 'ulid'],
            'action' => ['nullable', 'string', Rule::in(array_map(fn (AuditAction $action) => $action->value, AuditAction::forOrganizations()))],
            'group' => ['nullable', 'string', Rule::in(array_map(fn (AuditActionGroup $group) => $group->value, AuditActionGroup::forOrganizations()))],
            'subject' => ['nullable', 'string', 'max:64', 'alpha_dash'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filters(Organization $organization): AuditFilters
    {
        /** @var array{from?: string|null, to?: string|null, actor?: string|null, action?: string|null, group?: string|null, subject?: string|null} $input */
        $input = $this->safe()->only(['from', 'to', 'actor', 'action', 'group', 'subject']);

        return AuditFilters::fromInput($input, $organization->timezone);
    }
}
