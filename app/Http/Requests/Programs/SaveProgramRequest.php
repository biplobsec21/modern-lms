<?php

namespace App\Http\Requests\Programs;

use App\Actions\Programs\ProgramData;
use App\Domain\Programs\InvalidProgramComposition;
use App\Domain\Programs\ProgramComposition;
use App\Enums\ProgramSequencing;
use App\Support\Tenancy\OrganizationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A program's details (CRS-03). Shape and length are checked here for
 * field errors; code uniqueness, the owner's eligibility and the
 * composition rules are the Action's checks.
 */
class SaveProgramRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:5000'],
            'sequencing' => ['required', 'string', Rule::enum(ProgramSequencing::class)],
            'electives_required' => ['required', 'integer', 'min:0', 'max:'.ProgramComposition::MAX_COURSES],
            'owner' => ['nullable', 'string', 'max:26'],
            'outcomes' => ['array', 'max:'.ProgramComposition::MAX_OUTCOMES],
            'outcomes.*.id' => ['nullable', 'string', 'max:26'],
            'outcomes.*.statement' => ['required', 'string', 'max:500'],
            'courses' => ['required', 'array', 'min:1', 'max:'.ProgramComposition::MAX_COURSES],
            'courses.*.id' => ['required', 'string', app(OrganizationRules::class)->exists('courses')],
            'courses.*.required' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'courses.required' => __(InvalidProgramComposition::NO_COURSES),
            'courses.min' => __(InvalidProgramComposition::NO_COURSES),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'electives_required' => __('number of electives'),
            'outcomes.*.statement' => __('outcome'),
            'courses.*.id' => __('course'),
        ];
    }

    public function toData(): ProgramData
    {
        $owner = $this->string('owner')->trim()->toString();
        $outcomes = [];
        $courses = [];

        foreach ((array) $this->input('outcomes', []) as $outcome) {
            $id = is_array($outcome) ? trim((string) ($outcome['id'] ?? '')) : '';

            $outcomes[] = [
                'id' => $id === '' ? null : $id,
                'statement' => is_array($outcome) ? (string) ($outcome['statement'] ?? '') : '',
            ];
        }

        foreach ((array) $this->input('courses', []) as $course) {
            if (is_array($course)) {
                $courses[] = [
                    'id' => (string) ($course['id'] ?? ''),
                    'required' => filter_var($course['required'] ?? true, FILTER_VALIDATE_BOOLEAN),
                ];
            }
        }

        return new ProgramData(
            title: $this->string('title')->squish()->toString(),
            code: $this->string('code')->squish()->toString(),
            description: $this->filled('description') ? $this->string('description')->toString() : null,
            sequencing: $this->string('sequencing')->toString(),
            electivesRequired: $this->integer('electives_required'),
            owner: $owner === '' ? null : $owner,
            outcomes: $outcomes,
            courses: $courses,
        );
    }
}
