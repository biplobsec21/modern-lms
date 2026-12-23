<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a course is in its life (CRS-08). The moves between these are
 * decided by App\Domain\Courses\CourseLifecycle and nothing else.
 *
 * "In review" belongs to a course that was never published. A published or
 * suspended course whose changes are in review keeps its status, because
 * its current version is still what learners have.
 */
enum CourseStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Published = 'published';
    case Suspended = 'suspended';
    case Archived = 'archived';
    case Retired = 'retired';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Review => 'In review',
            self::Published => 'Published',
            self::Suspended => 'Suspended',
            self::Archived => 'Archived',
            self::Retired => 'Retired',
        };
    }
}
