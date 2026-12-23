<?php

declare(strict_types=1);

namespace App\Data;

use App\Domain\RichText\DocumentImages;
use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Models\Lesson;
use App\Models\LessonRevision;
use App\Models\Organization;
use App\Models\User;
use App\Support\RichText\RichText;

/**
 * One saved state of a lesson as the people who write the course read it
 * (CRS-15; openspec: lesson-revisions, "Reading revisions"). The lesson has
 * the shape of LessonDetails, so the same components show it. Never for
 * learners: instructor guidance is in it.
 */
final class LessonRevisionDetails
{
    /**
     * @return array{id: string, number: int, savedBy: string|null, savedAt: string, restoredFrom: int|null, current: bool}
     */
    public static function summary(LessonRevision $revision, Lesson $lesson): array
    {
        return [
            'id' => $revision->public_id,
            'number' => $revision->number,
            'savedBy' => $revision->author?->name,
            'savedAt' => $revision->created_at->toIso8601String(),
            'restoredFrom' => $revision->restored_from,
            'current' => $revision->number === $lesson->lock_version,
        ];
    }

    /**
     * The body is cleaned again on its way to the page, like any rich text
     * (CRS-21), and comes with where each of its images stands for this
     * viewer. `lockVersion` is the counter of the lesson as it is now,
     * which a restore sends back.
     *
     * @return array{
     *     id: string, title: string, type: array{value: string, label: string}, activity: bool, notice: string|null,
     *     estimatedMinutes: int|null, objectives: list<string>, body: array<string, mixed>|null, images: object, issues: null,
     *     instructorGuidance: string|null, url: string|null, module: array{id: string, title: string},
     *     lockVersion: int, lastChange: null, revisions: null
     * }
     */
    public static function lesson(LessonRevision $revision, Lesson $lesson, User $viewer, Organization $organization): array
    {
        $notice = $revision->type->placeholderNotice();
        $body = self::body($revision);

        return [
            'id' => $lesson->public_id,
            'title' => $revision->title,
            'type' => CourseOutline::type($revision->type),
            'activity' => $revision->type->isActivity(),
            'notice' => $notice === null ? null : (string) __($notice),
            'estimatedMinutes' => $revision->estimated_minutes,
            'objectives' => $revision->objectives ?? [],
            'body' => $body,
            'images' => (object) LessonImageStatus::map($viewer, $organization, DocumentImages::ids($body)),
            'issues' => null,
            'instructorGuidance' => $revision->instructor_guidance,
            'url' => $revision->url,
            'module' => ['id' => $lesson->module->public_id, 'title' => $lesson->module->title],
            'lockVersion' => $lesson->lock_version,
            'lastChange' => null,
            'revisions' => null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function body(LessonRevision $revision): ?array
    {
        try {
            return RichText::clean($revision->body);
        } catch (InvalidDocument|DocumentTooLarge $unreadable) {
            report($unreadable);

            return null;
        }
    }
}
