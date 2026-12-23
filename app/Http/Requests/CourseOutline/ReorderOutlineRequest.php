<?php

namespace App\Http\Requests\CourseOutline;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new order of a course's outline (CRS-04): modules in order, each with
 * its lessons in order, by public identifier. Whether it names exactly the
 * course's modules and lessons is the Action's check.
 */
class ReorderOutlineRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'order' => ['present', 'array', 'max:200'],
            'order.*.module' => ['required', 'string', 'max:26'],
            'order.*.lessons' => ['present', 'array', 'max:500'],
            'order.*.lessons.*' => ['required', 'string', 'max:26'],
        ];
    }

    /**
     * @return list<array{module: string, lessons: list<string>}>
     */
    public function order(): array
    {
        $order = [];

        foreach ((array) $this->input('order', []) as $entry) {
            if (is_array($entry)) {
                $order[] = [
                    'module' => (string) ($entry['module'] ?? ''),
                    'lessons' => array_values(array_map(strval(...), (array) ($entry['lessons'] ?? []))),
                ];
            }
        }

        return $order;
    }
}
