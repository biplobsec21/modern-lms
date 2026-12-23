<?php

declare(strict_types=1);

namespace App\Support\Courses;

use App\Actions\CourseOutline\LessonData;
use App\Domain\Courses\InvalidLessonLink;
use App\Domain\Courses\LessonImageNotUsable;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Domain\Editing\EditConflict;
use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\ListChanges;
use App\Support\Editing\EditLock;

/**
 * Saving new content to a lesson, shared by an ordinary edit and by
 * restoring a revision (CRS-05, CRS-06, CRS-15). Runs inside the Action's
 * transaction, after the course row is locked and the lesson re-read; the
 * Action records the audit entry from the changes this returns.
 */
final class LessonSaves
{
    /**
     * Refuse an out-of-date copy, apply the content, and when something
     * changed count the change and keep the revision.
     *
     * @return array<string, mixed> what changed, as the audit records it; empty when nothing did
     *
     * @throws EditConflict
     * @throws OutlineLimitExceeded
     * @throws InvalidLessonLink
     * @throws InvalidDocument
     * @throws DocumentTooLarge
     * @throws LessonImageNotUsable
     */
    public static function apply(User $actor, Organization $organization, Lesson $lesson, LessonData $data, ?int $restoredFrom = null): array
    {
        EditLock::assertCurrent($lesson, $data->lockVersion);

        $before = OutlineRecords::lessonSnapshot($lesson);
        $attributes = OutlineRecords::lessonAttributes($data);
        $images = LessonImages::resolve($actor, $organization, $lesson, $attributes['body']);

        $lesson->fill($attributes)->save();
        LessonImages::sync($lesson, $images);

        $changes = ListChanges::between($before, OutlineRecords::lessonSnapshot($lesson), long: OutlineRecords::LESSON_LONG);

        if ($changes !== []) {
            EditLock::bump($lesson);
            LessonRevisions::record($organization, $lesson, $actor, $restoredFrom);
        }

        return $changes;
    }
}
