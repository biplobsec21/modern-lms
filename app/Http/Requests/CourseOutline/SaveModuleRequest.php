<?php

namespace App\Http\Requests\CourseOutline;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A module's title and summary (CRS-04).
 */
class SaveModuleRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:2000'],
        ];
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
