<?php

declare(strict_types=1);

namespace App\Http\Requests\Features;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * An organization's choice for one optional module (ORG-11). The controller
 * authorizes against the organization in the address.
 */
class UpdateOrganizationFeatureRequest extends FormRequest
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
            'enabled' => ['required', 'boolean'],
        ];
    }
}
