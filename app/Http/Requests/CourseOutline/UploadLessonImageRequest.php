<?php

namespace App\Http\Requests\CourseOutline;

use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Models\Course;
use App\Models\Organization;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * An image for a lesson body (CRS-06). Only presence is checked here: type
 * and size live in the upload checks (App\Domain\Files\UploadRules).
 */
class UploadLessonImageRequest extends FormRequest
{
    /**
     * Authorize before validating, so nobody who may not edit the course
     * learns anything from validation errors.
     */
    public function authorize(): bool
    {
        $organization = $this->route('organization');
        $course = $this->route('course');

        return $organization instanceof Organization
            && $course instanceof Course
            && Gate::allows('update', [$course, $organization]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'file'],
        ];
    }

    /**
     * A file PHP itself turned away for its size never reaches the upload
     * checks, so it gets their message here.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['image.uploaded' => UploadRefused::tooLarge(FilePurpose::LessonImage->maxBytes())->translated()];
    }

    public function upload(): UploadedFile
    {
        $image = $this->file('image');

        abort_unless($image instanceof UploadedFile, 422);

        return $image;
    }
}
