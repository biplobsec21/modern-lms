<?php

namespace App\Http\Requests\CourseLifecycle;

use App\Domain\Courses\CourseNoteMissing;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The note or reason that goes with a lifecycle step (CRS-08, CRS-15).
 * Optional unless the route says `noteRequired`: sending back, suspending
 * and retiring need one, and the Action checks that again.
 */
class CourseMoveRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'note' => [$this->route()?->defaults['noteRequired'] ?? false ? 'required' : 'nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['note.required' => __(CourseNoteMissing::make()->getMessage())];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['note' => __('note')];
    }

    public function note(): ?string
    {
        return $this->filled('note') ? $this->string('note')->toString() : null;
    }
}
