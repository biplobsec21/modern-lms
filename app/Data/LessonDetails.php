<?php

namespace App\Data;

use App\Domain\RichText\DocumentImages;
use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Domain\RichText\Issue;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\User;
use App\Support\RichText\RichText;

/**
 * A lesson as its own page and its form see it (CRS-05, CRS-06). The
 * instructor guidance is part of it: these pages are for staff who may view
 * courses, never for learners.
 */
final class LessonDetails
{
    /**
     * The body is cleaned again here, on its way to the page (CRS-21), and
     * comes with where each of its images stands for this viewer. The
     * accessibility report is for people who may edit the lesson (A11Y-09);
     * everyone else gets null.
     *
     * @return array{
     *     id: string, title: string, type: array{value: string, label: string}, activity: bool, notice: string|null,
     *     estimatedMinutes: int|null, objectives: list<string>, body: array<string, mixed>|null,
     *     images: object, issues: list<array{code: string, message: string, path: list<int>, excerpt: string}>|null,
     *     instructorGuidance: string|null, url: string|null, module: array{id: string, title: string}
     * }
     */
    public static function from(Lesson $lesson, User $viewer, Organization $organization, bool $withReport = false): array
    {
        $notice = $lesson->type->placeholderNotice();
        $body = self::body($lesson);
        $images = LessonImageStatus::map($viewer, $organization, DocumentImages::ids($body));

        return [
            'id' => $lesson->public_id,
            'title' => $lesson->title,
            'type' => CourseOutline::type($lesson->type),
            'activity' => $lesson->type->isActivity(),
            'notice' => $notice === null ? null : (string) __($notice),
            'estimatedMinutes' => $lesson->estimated_minutes,
            'objectives' => $lesson->objectives ?? [],
            'body' => $body,
            // An object even when empty, so the page always gets a map.
            'images' => (object) $images,
            'issues' => $withReport ? RichText::report(self::issues($body, $images)) : null,
            'instructorGuidance' => $lesson->instructor_guidance,
            'url' => $lesson->url,
            'module' => ['id' => $lesson->module->public_id, 'title' => $lesson->module->title],
        ];
    }

    /**
     * A stored body that can no longer be read as a document is shown as
     * no content, never as an error page.
     *
     * @return array<string, mixed>|null
     */
    private static function body(Lesson $lesson): ?array
    {
        try {
            return RichText::clean($lesson->body);
        } catch (InvalidDocument|DocumentTooLarge $unreadable) {
            report($unreadable);

            return null;
        }
    }

    /**
     * The check's findings in reading order, with an entry for each image
     * whose file failed its check.
     *
     * @param  array<string, mixed>|null  $body
     * @param  array<string, array{state: string, url: string|null}>  $images
     * @return list<Issue>
     */
    private static function issues(?array $body, array $images): array
    {
        $issues = RichText::check($body);

        foreach (DocumentImages::parts($body) as $image) {
            if (($images[$image['file']]['state'] ?? null) === LessonImageStatus::REFUSED) {
                $issues[] = new Issue(Issue::IMAGE_REFUSED, $image['path'], $image['alt']);
            }
        }

        usort($issues, fn (Issue $a, Issue $b): int => $a->path <=> $b->path);

        return $issues;
    }
}
