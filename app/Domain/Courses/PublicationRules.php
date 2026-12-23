<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\RichText\DocumentImages;
use App\Enums\LessonType;

/**
 * The checks before a course is published or submitted for review
 * (CRS-08). They read the same snapshot that a version is copied from, so
 * what is checked is what is published.
 *
 * Blocking: no description, no outcome, no active owner, no module, a
 * module without a lesson, a text or reading lesson without a body, an
 * image that is still being checked or failed.
 *
 * Warnings: lessons whose activity is not set up yet, and lessons with
 * accessibility problems.
 *
 * A later sub-task adds its rule here (captions for a video, questions for
 * a quiz) and the fact it needs to PublicationFacts.
 */
final class PublicationRules
{
    /** Lesson types that are their body: without one there is nothing to read. */
    private const array NEEDS_BODY = [LessonType::Text, LessonType::Reading];

    /**
     * @param  array{details: array<string, mixed>, modules: list<array<string, mixed>>}  $snapshot  see CourseSnapshot
     */
    public static function report(array $snapshot, PublicationFacts $facts): PublicationReport
    {
        $blockers = [];
        $activities = 0;

        if (trim((string) ($snapshot['details']['description'] ?? '')) === '') {
            $blockers[] = ['code' => PublicationReport::DESCRIPTION_MISSING, 'name' => ''];
        }

        if (($snapshot['details']['outcomes'] ?? []) === []) {
            $blockers[] = ['code' => PublicationReport::OUTCOMES_MISSING, 'name' => ''];
        }

        if (! $facts->ownerIsActive) {
            $blockers[] = ['code' => PublicationReport::OWNER_MISSING, 'name' => ''];
        }

        if ($snapshot['modules'] === []) {
            $blockers[] = ['code' => PublicationReport::MODULES_MISSING, 'name' => ''];
        }

        foreach ($snapshot['modules'] as $module) {
            $lessons = $module['lessons'] ?? [];

            if ($lessons === []) {
                $blockers[] = ['code' => PublicationReport::MODULE_EMPTY, 'name' => (string) $module['title']];
            }

            foreach ($lessons as $lesson) {
                $type = LessonType::from((string) $lesson['type']);
                $body = is_array($lesson['body'] ?? null) ? $lesson['body'] : null;

                if ($type->isActivity()) {
                    $activities++;
                }

                if ($body === null && in_array($type, self::NEEDS_BODY, true)) {
                    $blockers[] = ['code' => PublicationReport::LESSON_BODY_MISSING, 'name' => (string) $lesson['title']];
                }

                if (array_intersect(DocumentImages::ids($body), $facts->imagesNotClean) !== []) {
                    $blockers[] = ['code' => PublicationReport::LESSON_IMAGE_NOT_CLEAN, 'name' => (string) $lesson['title']];
                }
            }
        }

        $warnings = [];

        if ($activities > 0) {
            $warnings[] = ['code' => PublicationReport::ACTIVITIES_NOT_SET_UP, 'count' => $activities];
        }

        if ($facts->lessonsWithAccessibilityProblems !== []) {
            $warnings[] = ['code' => PublicationReport::ACCESSIBILITY_PROBLEMS, 'count' => count($facts->lessonsWithAccessibilityProblems)];
        }

        return new PublicationReport($blockers, $warnings);
    }
}
