<?php

namespace App\Http\Requests\Resources;

use App\Actions\Resources\ResourceData;
use App\Concerns\CarriesLockVersion;
use App\Domain\Courses\CourseRules;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Domain\Resources\InvalidResource;
use App\Domain\Resources\ResourceRules;
use App\Domain\RichText\LinkAddress;
use App\Enums\ResourceKind;
use App\Models\LibraryResource;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * A library resource's details, for adding one and for changing one
 * (RES-02). Shape and length are checked here for field errors; the file's
 * own checks (type, size, what an office document contains) are the upload
 * rules', and every rule is checked again by the Action.
 */
class SaveResourceRequest extends FormRequest
{
    use CarriesLockVersion;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $adding = $this->resource() === null;
        $kind = $this->kind();

        return [
            // Only an edit has a loaded copy to be out of date.
            'lock_version' => $this->lockVersionRules(required: ! $adding),
            'kind' => $adding ? ['required', Rule::enum(ResourceKind::class)] : ['nullable'],
            'title' => ['required', 'string', 'max:'.ResourceRules::MAX_TITLE],
            'author' => ['nullable', 'string', 'max:'.ResourceRules::MAX_AUTHOR],
            'description' => ['nullable', 'string', 'max:'.ResourceRules::MAX_DESCRIPTION],
            'language' => ['nullable', 'string', Rule::in(array_keys((array) config('lms.course_languages')))],
            'audience' => ['nullable', 'string', 'max:'.ResourceRules::MAX_AUDIENCE],
            'rights_note' => [Rule::requiredIf($kind === ResourceKind::File), 'nullable', 'string', 'max:'.ResourceRules::MAX_RIGHTS_NOTE],
            'tags' => ['array', 'max:'.CourseRules::MAX_TAGS],
            'tags.*' => ['required', 'string', 'max:'.CourseRules::MAX_TAG_LENGTH],
            'label' => ['nullable', 'string', 'max:'.ResourceRules::MAX_LABEL],
            'published_on' => ['nullable', 'date_format:Y-m-d'],
            'identifier' => [Rule::requiredIf($kind === ResourceKind::Reference), 'nullable', 'string', 'max:'.ResourceRules::MAX_IDENTIFIER],
            'url' => $adding && $kind === ResourceKind::Link ? self::addressRules() : ['nullable'],
            // The upload rules give the field error for a wrong type or size.
            'file' => $adding && $kind === ResourceKind::File ? ['required', 'file'] : ['nullable'],
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public static function addressRules(): array
    {
        return [
            'required', 'string', 'max:'.ResourceRules::MAX_ADDRESS,
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || ! LinkAddress::isWeb(trim($value))) {
                    $fail(__(InvalidResource::ADDRESS));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...$this->lockVersionMessages(), ...self::fieldMessages()];
    }

    /**
     * The messages the resource forms share.
     *
     * @return array<string, string>
     */
    public static function fieldMessages(): array
    {
        return [
            'rights_note.required' => __(InvalidResource::RIGHTS_NOTE),
            'identifier.required' => __(InvalidResource::IDENTIFIER),
            'url.required' => __(InvalidResource::ADDRESS),
            'file.required' => __(InvalidResource::FILE),
            'note.required' => __(InvalidResource::NOTE),
            // PHP drops a file larger than the server accepts before any rule sees it.
            'file.uploaded' => UploadRefused::tooLarge(FilePurpose::Resource->maxBytes())->translated(),
            'file.file' => UploadRefused::tooLarge(FilePurpose::Resource->maxBytes())->translated(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'author' => __('author or source'),
            'audience' => __('who it is for'),
            'rights_note' => __('rights note'),
            'tags.*' => __('tag'),
            'label' => __('version label'),
            'published_on' => __('publication date'),
            'identifier' => __('ISBN or catalog number'),
            'url' => __('web address'),
        ];
    }

    /**
     * The resource being changed, or null when one is being added.
     */
    public function resource(): ?LibraryResource
    {
        $resource = $this->route('resource');

        return $resource instanceof LibraryResource ? $resource : null;
    }

    /**
     * The kind: the resource's own when it is changed, the submitted one
     * when it is added (a file when that is missing or unknown, which the
     * rules then refuse).
     */
    public function kind(): ResourceKind
    {
        return $this->resource()->kind ?? ResourceKind::tryFrom($this->string('kind')->toString()) ?? ResourceKind::File;
    }

    public function upload(): ?UploadedFile
    {
        $file = $this->file('file');

        return $file instanceof UploadedFile ? $file : null;
    }

    public function toData(): ResourceData
    {
        return new ResourceData(
            title: $this->string('title')->toString(),
            author: $this->input('author'),
            description: $this->input('description'),
            language: $this->input('language'),
            audience: $this->input('audience'),
            rightsNote: $this->input('rights_note'),
            tags: array_values(array_map(strval(...), (array) $this->input('tags', []))),
            label: $this->input('label'),
            publishedOn: $this->input('published_on'),
            identifier: $this->input('identifier'),
            url: $this->input('url'),
            lockVersion: $this->lockVersion(),
        );
    }
}
