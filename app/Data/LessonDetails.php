<?php

namespace App\Data;

use App\Models\Lesson;

/**
 * A lesson as its own page and its form see it (CRS-05, CRS-06). The
 * instructor guidance is part of it: these pages are for staff who may view
 * courses, never for learners.
 */
final class LessonDetails
{
    /**
     * @return array{
     *     id: string, title: string, type: array{value: string, label: string}, activity: bool, notice: string|null,
     *     estimatedMinutes: int|null, objectives: list<string>, body: string|null, instructorGuidance: string|null,
     *     url: string|null, module: array{id: string, title: string}
     * }
     */
    public static function from(Lesson $lesson): array
    {
        $notice = $lesson->type->placeholderNotice();

        return [
            'id' => $lesson->public_id,
            'title' => $lesson->title,
            'type' => CourseOutline::type($lesson->type),
            'activity' => $lesson->type->isActivity(),
            'notice' => $notice === null ? null : (string) __($notice),
            'estimatedMinutes' => $lesson->estimated_minutes,
            'objectives' => $lesson->objectives ?? [],
            'body' => $lesson->body,
            'instructorGuidance' => $lesson->instructor_guidance,
            'url' => $lesson->url,
            'module' => ['id' => $lesson->module->public_id, 'title' => $lesson->module->title],
        ];
    }
}
