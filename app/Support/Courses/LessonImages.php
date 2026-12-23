<?php

declare(strict_types=1);

namespace App\Support\Courses;

use App\Domain\Courses\LessonImageNotUsable;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Domain\Courses\OutlineRules;
use App\Domain\Files\FilePurpose;
use App\Domain\RichText\DocumentImages;
use App\Enums\ScanState;
use App\Models\Course;
use App\Models\CourseVersionImage;
use App\Models\Lesson;
use App\Models\LessonImage;
use App\Models\LessonRevision;
use App\Models\LessonRevisionImage;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * The image files of lesson bodies (CRS-06): which files a body may name,
 * who may be shown them, and the links between lessons and files that the
 * download rule and the file cleanup read. Runs inside the calling
 * Action's transaction with the organization selected; the lesson's audit
 * entry already says that its body changed.
 */
final class LessonImages
{
    /**
     * The file behind every image a body names (design decision 5). Each
     * must be a lesson image of this organization that has not failed its
     * check, and one the person saving may use: already in this lesson,
     * uploaded by them, or used by a lesson of a course they may view.
     *
     * @param  array<string, mixed>|null  $document  a cleaned document
     * @return Collection<int, MediaFile>
     *
     * @throws LessonImageNotUsable
     * @throws OutlineLimitExceeded
     */
    public static function resolve(User $actor, Organization $organization, ?Lesson $lesson, ?array $document): Collection
    {
        $ids = DocumentImages::ids($document);

        if (count($ids) > OutlineRules::MAX_IMAGES_PER_LESSON) {
            throw OutlineLimitExceeded::images();
        }

        if ($ids === []) {
            return new Collection;
        }

        $files = self::files($organization, $ids);
        $refused = [ScanState::Infected, ScanState::Rejected];

        if ($files->count() !== count($ids) || $files->contains(fn (MediaFile $file): bool => in_array($file->scan_state, $refused, true))) {
            throw LessonImageNotUsable::make();
        }

        // Images this lesson uses now, and those its kept revisions used,
        // so a restored revision may name its pictures again.
        $own = $lesson === null ? [] : [
            ...LessonImage::query()->where('lesson_id', $lesson->id)->pluck('media_file_id')->all(),
            ...LessonRevisionImage::query()
                ->whereIn('lesson_revision_id', LessonRevision::query()->where('lesson_id', $lesson->id)->select('id'))
                ->pluck('media_file_id')
                ->all(),
        ];
        $others = $files->reject(fn (MediaFile $file): bool => in_array($file->id, $own, true) || $file->uploaded_by === $actor->id);

        if ($others->isNotEmpty() && self::visible($actor, $organization, $others)->count() !== $others->count()) {
            throw LessonImageNotUsable::make();
        }

        return $files->values();
    }

    /**
     * Make the lesson's links match the files its body now names. A newly
     * used file is marked as in use; a file no lesson uses any more is
     * handed back to the file cleanup.
     *
     * @param  Collection<int, MediaFile>  $files
     */
    public static function sync(Lesson $lesson, Collection $files): void
    {
        $links = LessonImage::query()->where('lesson_id', $lesson->id)->get();
        $wanted = $files->pluck('id')->all();
        $dropped = $links->reject(fn (LessonImage $link): bool => in_array($link->media_file_id, $wanted, true));

        $dropped->each->delete();

        foreach ($files as $file) {
            if ($links->contains('media_file_id', $file->id)) {
                continue;
            }

            LessonImage::query()->create([
                'organization_id' => $lesson->organization_id,
                'lesson_id' => $lesson->id,
                'media_file_id' => $file->id,
            ]);

            if ($file->attached_at === null) {
                $file->forceFill(['attached_at' => now()])->save();
            }
        }

        self::markUnused($dropped->map(fn (LessonImage $link): int => $link->media_file_id)->values()->all());
    }

    /**
     * Drop the links of lessons that are about to be deleted. Call it
     * before the lessons go.
     *
     * @param  iterable<Lesson>  $lessons
     */
    public static function release(iterable $lessons): void
    {
        $lessonIds = Collection::make($lessons)->pluck('id')->all();

        if ($lessonIds === []) {
            return;
        }

        $links = LessonImage::query()->whereIn('lesson_id', $lessonIds)->get();

        $links->each->delete();

        // The lessons' revisions go with them, and so do their image links.
        self::markUnused([
            ...$links->map(fn (LessonImage $link): int => $link->media_file_id)->unique()->values()->all(),
            ...LessonRevisions::forget($lessons),
        ]);
    }

    /**
     * Whether this person may be shown a lesson image, whatever its check
     * says (RES-07): its uploader while no lesson uses it; after that,
     * whoever may view the course of a lesson or of a version that uses it.
     */
    public static function visibleTo(User $user, Organization $organization, MediaFile $file): bool
    {
        return self::visible($user, $organization, new Collection([$file]))->isNotEmpty();
    }

    /**
     * The files among these that this person may be shown.
     *
     * @param  Collection<int, MediaFile>  $files
     * @return Collection<int, MediaFile>
     */
    public static function visible(User $user, Organization $organization, Collection $files): Collection
    {
        $files = $files->filter(fn (MediaFile $file): bool => $file->organization_id === $organization->id && $file->purpose === FilePurpose::LessonImage);

        if ($files->isEmpty()) {
            return $files->values();
        }

        $fileIds = $files->pluck('id')->all();

        // A file is used by the lessons that name it, by their kept
        // revisions, and by the versions that were published with it.
        $uses = LessonImage::query()->whereIn('media_file_id', $fileIds)->with('lesson')->get()
            ->map(fn (LessonImage $link): array => ['file' => $link->media_file_id, 'course' => $link->lesson->course_id])
            ->concat(LessonRevisionImage::query()->whereIn('media_file_id', $fileIds)->with('revision.lesson')->get()
                ->map(fn (LessonRevisionImage $link): array => ['file' => $link->media_file_id, 'course' => $link->revision->lesson->course_id]))
            ->concat(CourseVersionImage::query()->whereIn('media_file_id', $fileIds)->with('version')->get()
                ->map(fn (CourseVersionImage $link): array => ['file' => $link->media_file_id, 'course' => $link->version->course_id]));

        /** @var Collection<int, Collection<int, int>> $coursesByFile file id => course ids */
        $coursesByFile = $uses->groupBy('file')
            ->map(fn (Collection $rows): Collection => $rows->map(fn (array $row): int => $row['course'])->unique()->values());

        $viewable = Course::query()
            ->whereIn('id', $coursesByFile->flatten()->unique()->values()->all())
            ->get()
            ->filter(fn (Course $course): bool => Gate::forUser($user)->allows('view', [$course, $organization]))
            ->pluck('id')
            ->all();

        return $files->filter(function (MediaFile $file) use ($user, $coursesByFile, $viewable): bool {
            $courses = $coursesByFile->get($file->id);

            if ($courses === null) {
                return $file->uploaded_by === $user->id;
            }

            return $courses->intersect($viewable)->isNotEmpty();
        })->values();
    }

    /**
     * The organization's lesson image files with these identifiers.
     *
     * @param  list<string>  $ids
     * @return Collection<int, MediaFile>
     */
    public static function files(Organization $organization, array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return MediaFile::query()
            ->where('organization_id', $organization->id)
            ->where('purpose', FilePurpose::LessonImage)
            ->whereIn('public_id', $ids)
            ->get()
            ->values();
    }

    /**
     * Hand files back to the file cleanup, unless a lesson, a kept revision
     * or a version still uses them.
     *
     * @param  array<int, int>  $fileIds
     */
    public static function markUnused(array $fileIds): void
    {
        if ($fileIds === []) {
            return;
        }

        $stillUsed = [
            ...LessonImage::query()->whereIn('media_file_id', $fileIds)->pluck('media_file_id')->all(),
            // A kept revision keeps its images, so it can be restored whole.
            ...LessonRevisionImage::query()->whereIn('media_file_id', $fileIds)->pluck('media_file_id')->all(),
            // A version keeps its images for good (CRS-09).
            ...CourseVersionImage::query()->whereIn('media_file_id', $fileIds)->pluck('media_file_id')->all(),
        ];

        MediaFile::query()
            ->whereIn('id', array_values(array_diff($fileIds, $stillUsed)))
            ->get()
            ->each(fn (MediaFile $file) => $file->forceFill(['attached_at' => null])->save());
    }
}
