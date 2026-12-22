<?php

declare(strict_types=1);

namespace App\Http\Requests\Features;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The platform default and lock of one optional module (ORG-11). The route
 * admits platform administrators only.
 */
class UpdatePlatformFeatureRequest extends FormRequest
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
            'locked' => ['required', 'boolean'],
        ];
    }
}
