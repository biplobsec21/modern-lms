<?php

namespace App\Http\Requests\CourseOutline;

use App\Concerns\CarriesLockVersion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A module's title and summary (CRS-04).
 */
class SaveModuleRequest extends FormRequest
{
    use CarriesLockVersion;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'lock_version' => $this->lockVersionRules(required: $this->route('module') !== null),
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->lockVersionMessages();
    }

    public function title(): string
    {
        return $this->string('title')->squish()->toString();
    }

    public function summary(): ?string
    {
        return $this->filled('summary') ? $this->string('summary')->toString() : null;
    }
}
