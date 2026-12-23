<?php

namespace App\Http\Requests\CourseOutline;

use App\Concerns\CarriesLockVersion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Restoring a revision is a save of the lesson (CRS-15), so it carries the
 * lesson's change counter as the revision page loaded it.
 */
class RestoreRevisionRequest extends FormRequest
{
    use CarriesLockVersion;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['lock_version' => $this->lockVersionRules(required: true)];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->lockVersionMessages();
    }
}
