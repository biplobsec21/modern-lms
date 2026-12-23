<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What an entry in a course's history is (CRS-15): one of the lifecycle
 * moves (the same values as CourseMove), or a change to the course's
 * details.
 */
enum CourseEventType: string
{
    case Submitted = 'submitted';
    case Withdrawn = 'withdrawn';
    case SentBack = 'sent_back';
    case Published = 'published';
    case Suspended = 'suspended';
    case Resumed = 'resumed';
    case Archived = 'archived';
    case Restored = 'restored';
    case Retired = 'retired';
    case DetailsChanged = 'details_changed';

    /**
     * What the history calls the entry. The English text is also the
     * translation key.
     */
    public function label(): string
    {
        return $this === self::DetailsChanged
            ? 'Details changed'
            : CourseMove::from($this->value)->label();
    }

    /**
     * What each part of a course's details is called in the history, by
     * the key the audit records it under.
     *
     * @return array<string, string>
     */
    public static function detailLabels(): array
    {
        return [
            'title' => 'Title',
            'course_code' => 'Code',
            'level' => 'Level',
            'language' => 'Language',
            'duration_minutes' => 'Estimated duration',
            'category' => 'Category',
            'owner' => 'Owner',
            'description' => 'Description',
            'outcomes' => 'Outcomes',
            'tags' => 'Tags',
            'prerequisites' => 'Prerequisites',
            'instructors' => 'Instructors',
        ];
    }
}
