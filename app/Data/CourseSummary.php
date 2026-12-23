<?php

namespace App\Data;

use App\Models\Course;
use App\Models\Organization;
use App\Support\Courses\CourseRecords;

/**
 * A course as the course list sees it (CRS-02): public identifier, short
 * details, and its owner's name only while the owner is an active member.
 */
readonly class CourseSummary
{
    public function __construct(
        public string $id,
        public string $code,
        public string $title,
        public ?string $level,
        public string $language,
        public ?string $category,
        public ?string $owner,
        public string $status,
        public string $statusValue,
        public bool $inReview,
    ) {}

    /**
     * @param  iterable<Course>  $courses  with category and owner loaded
     * @return list<self>
     */
    public static function list(iterable $courses, Organization $organization): array
    {
        $courses = [...$courses];
        $active = CourseRecords::activeMemberIds($organization, array_values(array_unique(array_map(fn (Course $course): int => $course->owner_id, $courses))));
        $languages = (array) config('lms.course_languages');

        return array_values(array_map(fn (Course $course): self => new self(
            id: $course->public_id,
            code: $course->code,
            title: $course->title,
            level: $course->level,
            language: (string) ($languages[$course->language] ?? $course->language),
            category: $course->category?->name,
            owner: in_array($course->owner_id, $active, true) ? $course->owner->name : null,
            status: __($course->status->label()),
            statusValue: $course->status->value,
            // A published course whose changes are in review, too.
            inReview: $course->review_requested_at !== null,
        ), $courses));
    }
}
