<?php

declare(strict_types=1);

namespace App\Support\Courses;

use App\Domain\RichText\DocumentImages;
use App\Models\Course;
use App\Models\CourseVersion;
use App\Models\CourseVersionImage;
use App\Models\CourseVersionLesson;
use App\Models\CourseVersionModule;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;

/**
 * Writes a version of a course (CRS-09; design decisions 1, 2 and 9). This
 * is the only place that creates version rows; nothing ever changes or
 * deletes them. Runs inside the publishing Action's transaction, with the
 * course row locked, so two publications cannot take the same number.
 */
final class CourseVersions
{
    /**
     * Copy the snapshot into the next version of the course.
     *
     * @param  array{details: array<string, mixed>, modules: list<array<string, mixed>>}  $snapshot  from CourseSnapshot::of()
     */
    public static function write(Organization $organization, Course $course, array $snapshot, User $publisher, ?string $note): CourseVersion
    {
        $details = $snapshot['details'];
        $scope = ['organization_id' => $organization->id];

        $version = CourseVersion::query()->create([
            ...$scope,
            'course_id' => $course->id,
            'number' => (int) CourseVersion::query()->where('course_id', $course->id)->max('number') + 1,
            'published_by' => $publisher->id,
            'published_at' => now(),
            'note' => $note,
            'title' => $details['title'],
            'code' => $details['code'],
            'description' => $details['description'],
            'level' => $details['level'],
            'language' => $details['language'],
            'duration_minutes' => $details['duration_minutes'],
            'category_name' => $details['category'],
            'outcomes' => $details['outcomes'],
            'content_hash' => CourseSnapshot::hash($snapshot),
        ]);

        $files = [];

        foreach ($snapshot['modules'] as $position => $module) {
            $copy = CourseVersionModule::query()->create([
                ...$scope,
                'course_version_id' => $version->id,
                'module_key' => $module['key'],
                'position' => $position + 1,
                'title' => $module['title'],
                'summary' => $module['summary'],
            ]);

            foreach ($module['lessons'] as $lessonPosition => $lesson) {
                CourseVersionLesson::query()->create([
                    ...$scope,
                    'course_version_id' => $version->id,
                    'course_version_module_id' => $copy->id,
                    'lesson_key' => $lesson['key'],
                    'position' => $lessonPosition + 1,
                    'title' => $lesson['title'],
                    'type' => $lesson['type'],
                    'estimated_minutes' => $lesson['estimated_minutes'],
                    'objectives' => $lesson['objectives'] === [] ? null : $lesson['objectives'],
                    'body' => $lesson['body'],
                    'instructor_guidance' => $lesson['instructor_guidance'],
                    'url' => $lesson['url'],
                ]);

                array_push($files, ...DocumentImages::ids($lesson['body']));
            }
        }

        // The image files the version's lessons name stay in use for as
        // long as the version exists, which is for good.
        LessonImages::files($organization, array_values(array_unique($files)))->each(function (MediaFile $file) use ($scope, $version): void {
            CourseVersionImage::query()->create([...$scope, 'course_version_id' => $version->id, 'media_file_id' => $file->id]);

            if ($file->attached_at === null) {
                $file->forceFill(['attached_at' => now()])->save();
            }
        });

        return $version;
    }
}
