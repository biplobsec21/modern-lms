<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A step in the life of a course (CRS-01, CRS-08). Each one is an Action in
 * app/Actions/CourseLifecycle and a row in the course's history.
 */
enum CourseMove: string
{
    case Submit = 'submitted';
    case Withdraw = 'withdrawn';
    case SendBack = 'sent_back';
    case Publish = 'published';
    case Suspend = 'suspended';
    case Resume = 'resumed';
    case Archive = 'archived';
    case Restore = 'restored';
    case Retire = 'retired';

    /**
     * What the history calls the step. The English text is also the
     * translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Submit => 'Submitted for review',
            self::Withdraw => 'Review withdrawn',
            self::SendBack => 'Sent back with changes requested',
            self::Publish => 'Published',
            self::Suspend => 'Suspended',
            self::Resume => 'Resumed',
            self::Archive => 'Archived',
            self::Restore => 'Restored',
            self::Retire => 'Retired',
        };
    }

    /**
     * Whether the step must come with a note or reason.
     */
    public function needsNote(): bool
    {
        return in_array($this, [self::SendBack, self::Suspend, self::Retire], true);
    }
}
