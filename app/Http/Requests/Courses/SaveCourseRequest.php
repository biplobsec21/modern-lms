<?php

namespace App\Http\Requests\Courses;

use App\Actions\Courses\CourseData;
use App\Concerns\CarriesLockVersion;
use App\Domain\Courses\CourseRules;
use App\Support\Tenancy\OrganizationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A course's details (CRS-02). Shape and length are checked here for field
 * errors; uniqueness, eligibility of people, same-organization references
 * and the prerequisite graph are the Action's checks. Other records are
 * named by public identifier and never trusted beyond that.
 */
class SaveCourseRequest extends FormRequest
{
    use CarriesLockVersion;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $organization = app(OrganizationRules::class);

        return [
            // Only an edit has a loaded copy to be out of date.
            'lock_version' => $this->lockVersionRules(required: $this->route('course') !== null),
            'title' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:5000'],
            'level' => ['nullable', 'string', 'max:60'],
            'language' => ['required', 'string', Rule::in(array_keys((array) config('lms.course_languages')))],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600000'],
            'category' => ['nullable', 'string', $organization->exists('course_categories')],
            'owner' => ['nullable', 'string', 'max:26'],
            'outcomes' => ['array', 'max:'.CourseRules::MAX_OUTCOMES],
            'outcomes.*.id' => ['nullable', 'string', 'max:26'],
            'outcomes.*.statement' => ['required', 'string', 'max:'.CourseRules::MAX_OUTCOME_LENGTH],
            'tags' => ['array', 'max:'.CourseRules::MAX_TAGS],
            'tags.*' => ['required', 'string', 'max:'.CourseRules::MAX_TAG_LENGTH],
            'prerequisites' => ['array', 'max:'.CourseRules::MAX_PREREQUISITES],
            'prerequisites.*' => ['required', 'string', 'distinct', $organization->exists('courses')],
            'instructors' => ['array', 'max:'.CourseRules::MAX_INSTRUCTORS],
            'instructors.*' => ['required', 'string', 'distinct', 'max:26'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->lockVersionMessages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'duration_minutes' => __('estimated duration'),
            'outcomes.*.statement' => __('outcome'),
            'tags.*' => __('tag'),
            'prerequisites.*' => __('prerequisite'),
            'instructors.*' => __('instructor'),
        ];
    }

    /**
     * The submitted owner, or null when the form named none.
     */
    public function owner(): ?string
    {
        $owner = $this->string('owner')->trim()->toString();

        return $owner === '' ? null : $owner;
    }

    /**
     * @return list<string>
     */
    public function instructors(): array
    {
        return array_values(array_map(strval(...), (array) $this->input('instructors', [])));
    }

    /**
     * @param  list<string>|null  $instructors  null keeps the current instructors
     */
    public function toData(?string $owner, ?array $instructors): CourseData
    {
        $category = $this->string('category')->trim()->toString();
        $outcomes = [];

        foreach ((array) $this->input('outcomes', []) as $outcome) {
            $id = is_array($outcome) ? trim((string) ($outcome['id'] ?? '')) : '';

            $outcomes[] = [
                'id' => $id === '' ? null : $id,
                'statement' => is_array($outcome) ? (string) ($outcome['statement'] ?? '') : '',
            ];
        }

        return new CourseData(
            title: $this->string('title')->squish()->toString(),
            code: $this->string('code')->squish()->toString(),
            description: $this->filled('description') ? $this->string('description')->toString() : null,
            level: $this->filled('level') ? $this->string('level')->squish()->toString() : null,
            language: $this->string('language')->toString(),
            durationMinutes: $this->filled('duration_minutes') ? $this->integer('duration_minutes') : null,
            category: $category === '' ? null : $category,
            owner: $owner,
            lockVersion: $this->lockVersion(),
            outcomes: $outcomes,
            tags: array_values(array_map(strval(...), (array) $this->input('tags', []))),
            prerequisites: array_values(array_map(strval(...), (array) $this->input('prerequisites', []))),
            instructors: $instructors,
        );
    }
}
