<?php

namespace App\Http\Requests\Organizations;

use App\Models\Organization;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * A new organization logo (ORG-09). Only presence is checked here: the type
 * and size rules live in the upload checks (App\Domain\Files\UploadRules), so
 * every caller gets them.
 */
class SaveOrganizationLogoRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'logo' => ['required', 'file'],
        ];
    }

    public function logo(): UploadedFile
    {
        $file = $this->file('logo');

        abort_unless($file instanceof UploadedFile, 422);

        return $file;
    }
}
