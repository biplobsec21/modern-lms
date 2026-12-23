<?php

namespace App\Http\Requests\Resources;

use App\Actions\Resources\ResourceVersionData;
use App\Concerns\CarriesLockVersion;
use App\Domain\Resources\ResourceRules;
use App\Enums\ResourceKind;
use App\Models\LibraryResource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * A new version of a library resource (RES-05): a new file, a new address
 * or a new edition, with a note on what changed. The file's own checks are
 * the upload rules', and every rule is checked again by the Action.
 */
class SupersedeResourceRequest extends FormRequest
{
    use CarriesLockVersion;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $resource = $this->route('resource');
        $kind = $resource instanceof LibraryResource ? $resource->kind : ResourceKind::File;

        return [
            'lock_version' => $this->lockVersionRules(required: true),
            'note' => ['required', 'string', 'max:'.ResourceRules::MAX_NOTE],
            'label' => ['nullable', 'string', 'max:'.ResourceRules::MAX_LABEL],
            'published_on' => ['nullable', 'date_format:Y-m-d'],
            'identifier' => [Rule::requiredIf($kind === ResourceKind::Reference), 'nullable', 'string', 'max:'.ResourceRules::MAX_IDENTIFIER],
            'url' => $kind === ResourceKind::Link ? SaveResourceRequest::addressRules() : ['nullable'],
            'file' => $kind === ResourceKind::File ? ['required', 'file'] : ['nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...$this->lockVersionMessages(), ...SaveResourceRequest::fieldMessages()];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'note' => __('note'),
            'label' => __('version label'),
            'published_on' => __('publication date'),
            'identifier' => __('ISBN or catalog number'),
            'url' => __('web address'),
        ];
    }

    public function upload(): ?UploadedFile
    {
        $file = $this->file('file');

        return $file instanceof UploadedFile ? $file : null;
    }

    public function toData(): ResourceVersionData
    {
        return new ResourceVersionData(
            note: $this->input('note'),
            label: $this->input('label'),
            publishedOn: $this->input('published_on'),
            identifier: $this->input('identifier'),
            url: $this->input('url'),
            lockVersion: $this->lockVersion(),
        );
    }
}
