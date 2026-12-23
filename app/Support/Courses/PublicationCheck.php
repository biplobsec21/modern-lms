<?php

declare(strict_types=1);

namespace App\Support\Courses;

use App\Domain\Courses\PublicationFacts;
use App\Domain\Courses\PublicationReport;
use App\Domain\Courses\PublicationRules;
use App\Domain\RichText\DocumentImages;
use App\Models\Course;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Support\RichText\RichText;

/**
 * Gathers what the publication checks need to know about a course and runs
 * them (CRS-08; design decision 6).
 */
final class PublicationCheck
{
    /**
     * @param  array{details: array<string, mixed>, modules: list<array<string, mixed>>}  $snapshot  from CourseSnapshot::of()
     */
    public static function for(Organization $organization, Course $course, array $snapshot): PublicationReport
    {
        $images = [];
        $withProblems = [];

        foreach ($snapshot['modules'] as $module) {
            foreach ($module['lessons'] as $lesson) {
                array_push($images, ...DocumentImages::ids($lesson['body']));

                if (RichText::check($lesson['body']) !== []) {
                    $withProblems[] = $lesson['key'];
                }
            }
        }

        $images = array_values(array_unique($images));
        $clean = LessonImages::files($organization, $images)
            ->filter(fn (MediaFile $file): bool => $file->hasPassedCheck())
            ->map(fn (MediaFile $file): string => strtoupper($file->public_id))
            ->all();

        return PublicationRules::report($snapshot, new PublicationFacts(
            ownerIsActive: CourseRecords::activeMemberIds($organization, [$course->owner_id]) !== [],
            imagesNotClean: array_values(array_diff($images, $clean)),
            lessonsWithAccessibilityProblems: $withProblems,
        ));
    }

    /**
     * The report as the page receives it, with messages in the reader's
     * language.
     *
     * @return array{ready: bool, blockers: list<array{code: string, message: string}>, warnings: list<array{code: string, message: string}>}
     */
    public static function toArray(PublicationReport $report): array
    {
        return [
            'ready' => $report->isReady(),
            'blockers' => array_map(fn (array $blocker): array => [
                'code' => $blocker['code'],
                'message' => (string) __(PublicationReport::MESSAGES[$blocker['code']], ['name' => $blocker['name']]),
            ], $report->blockers),
            'warnings' => array_map(fn (array $warning): array => [
                'code' => $warning['code'],
                'message' => (string) __(PublicationReport::MESSAGES[$warning['code']], ['count' => $warning['count']]),
            ], $report->warnings),
        ];
    }
}
