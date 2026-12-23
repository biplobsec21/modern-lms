<?php

namespace App\Http\Requests\CourseOutline;

use App\Actions\CourseOutline\LessonData;
use App\Concerns\CarriesLockVersion;
use App\Domain\Courses\InvalidLessonLink;
use App\Domain\Courses\OutlineRules;
use App\Domain\RichText\InvalidDocument;
use App\Enums\LessonType;
use App\Support\RichText\DocumentInput;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A lesson's fields (CRS-05, CRS-06). Shape and length are checked here for
 * field errors; the Action checks the limits and the address again.
 */
class SaveLessonRequest extends FormRequest
{
    use CarriesLockVersion;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'lock_version' => $this->lockVersionRules(required: $this->route('lesson') !== null),
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', Rule::enum(LessonType::class)],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:6000'],
            'objectives' => ['array', 'max:'.OutlineRules::MAX_OBJECTIVES],
            'objectives.*' => ['required', 'string', 'max:'.OutlineRules::MAX_OBJECTIVE_LENGTH],
            // A rich-text document; the Action cleans it and checks its limits.
            'body' => ['nullable', 'array'],
            'instructor_guidance' => ['nullable', 'string', 'max:5000'],
            'url' => [
                Rule::requiredIf(fn (): bool => $this->input('type') === LessonType::ExternalLink->value),
                'nullable', 'string', 'max:2048', 'regex:#^https?://#i', 'url',
            ],
        ];
    }

    /**
     * The editor sends the body as the text of a JSON document.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['body' => DocumentInput::decode($this->input('body'))]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $link = __(InvalidLessonLink::make()->getMessage());
        $unreadable = __(InvalidDocument::make()->getMessage());

        return ['url.required' => $link, 'url.regex' => $link, 'url.url' => $link, 'body.array' => $unreadable, ...$this->lockVersionMessages()];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'estimated_minutes' => __('estimated time'),
            'objectives.*' => __('objective'),
            'url' => __('web address'),
        ];
    }

    public function toData(): LessonData
    {
        return new LessonData(
            title: $this->string('title')->squish()->toString(),
            type: LessonType::from($this->string('type')->toString()),
            estimatedMinutes: $this->filled('estimated_minutes') ? $this->integer('estimated_minutes') : null,
            objectives: array_values(array_map(strval(...), (array) $this->input('objectives', []))),
            body: is_array($this->input('body')) ? $this->input('body') : null,
            instructorGuidance: $this->filled('instructor_guidance') ? $this->string('instructor_guidance')->toString() : null,
            url: $this->filled('url') ? $this->string('url')->trim()->toString() : null,
            lockVersion: $this->lockVersion(),
        );
    }
}
