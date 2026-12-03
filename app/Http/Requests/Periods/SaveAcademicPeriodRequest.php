<?php

namespace App\Http\Requests\Periods;

use App\Actions\Periods\PeriodData;
use App\Domain\Periods\InvalidPeriodDates;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A period's name and calendar days (ORG-14). The date order is checked
 * here for field errors and again by the PeriodDates rule in the Action;
 * the name's uniqueness is the Action's check.
 */
class SaveAcademicPeriodRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'grades_close_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:ends_on'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ends_on.after_or_equal' => __(InvalidPeriodDates::ENDS_BEFORE_START),
            'grades_close_on.after_or_equal' => __(InvalidPeriodDates::GRADES_CLOSE_BEFORE_END),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'starts_on' => __('start date'),
            'ends_on' => __('end date'),
            'grades_close_on' => __('grade close date'),
        ];
    }

    public function toData(): PeriodData
    {
        return new PeriodData(
            name: $this->string('name')->squish()->toString(),
            startsOn: $this->string('starts_on')->toString(),
            endsOn: $this->string('ends_on')->toString(),
            gradesCloseOn: $this->string('grades_close_on')->toString(),
        );
    }
}
