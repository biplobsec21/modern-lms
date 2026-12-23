<?php

declare(strict_types=1);

namespace App\Support\Courses;

use App\Domain\RichText\DocumentImages;
use App\Models\Lesson;
use App\Models\LessonRevision;
use App\Models\LessonRevisionImage;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The saved states of lessons (CRS-15; openspec: lesson-revisions). Runs
 * inside the saving Action's transaction, with the organization selected.
 * A revision's number is the lesson's change counter at that save, so a
 * lesson's counter is always the number of its newest revision.
 */
final class LessonRevisions
{
    /** How many revisions a lesson keeps; older ones are removed on save. */
    public const int KEPT = 50;

    /**
     * Keep the lesson as it is now as its newest revision, link the images
     * its body names, and drop the oldest revisions beyond the limit.
     * Call it after the lesson's counter was set for this save.
     *
     * @param  User|null  $by  nobody for a state that no person saved (demo data)
     */
    public static function record(Organization $organization, Lesson $lesson, ?User $by, ?int $restoredFrom = null): LessonRevision
    {
        $revision = LessonRevision::query()->create([
            'organization_id' => $lesson->organization_id,
            'lesson_id' => $lesson->id,
            'number' => $lesson->lock_version,
            'saved_by' => $by?->id,
            'restored_from' => $restoredFrom,
            'title' => $lesson->title,
            'type' => $lesson->type,
            'estimated_minutes' => $lesson->estimated_minutes,
            'objectives' => $lesson->objectives,
            'body' => $lesson->body,
            'instructor_guidance' => $lesson->instructor_guidance,
            'url' => $lesson->url,
            'created_at' => now(),
        ]);

        LessonImages::files($organization, DocumentImages::ids($lesson->body))->each(function (MediaFile $file) use ($revision): void {
            LessonRevisionImage::query()->create([
                'organization_id' => $revision->organization_id,
                'lesson_revision_id' => $revision->id,
                'media_file_id' => $file->id,
                'created_at' => now(),
            ]);
        });

        $surplus = LessonRevision::query()
            ->where('lesson_id', $lesson->id)
            ->orderByDesc('number')
            ->skip(self::KEPT)
            ->take(PHP_INT_MAX)
            ->get();

        LessonImages::markUnused(self::remove($surplus));

        return $revision;
    }

    /**
     * Delete the revisions of lessons that are about to be deleted. Returns
     * the files they named, for the caller to hand back to the file cleanup
     * once nothing else uses them.
     *
     * @param  iterable<Lesson>  $lessons
     * @return list<int>
     */
    public static function forget(iterable $lessons): array
    {
        $lessonIds = Collection::make($lessons)->pluck('id')->all();

        if ($lessonIds === []) {
            return [];
        }

        return self::remove(LessonRevision::query()->whereIn('lesson_id', $lessonIds)->get());
    }

    /**
     * @param  Collection<int, LessonRevision>  $revisions
     * @return list<int> the image files those revisions named
     */
    private static function remove(Collection $revisions): array
    {
        if ($revisions->isEmpty()) {
            return [];
        }

        $links = LessonRevisionImage::query()->whereIn('lesson_revision_id', $revisions->pluck('id')->all())->get();

        $links->each->delete();
        $revisions->each->delete();

        return array_values(array_unique($links->map(fn (LessonRevisionImage $link): int => $link->media_file_id)->all()));
    }
}
