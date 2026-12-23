<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What kind of thing a lesson is (CRS-05). The last four are activities:
 * until their own features exist, such a lesson holds its place in the
 * outline and says its activity is not set up yet.
 *
 * Every method is a match without a default arm, so a new type cannot be
 * added without deciding its label and whether it is an activity.
 */
enum LessonType: string
{
    case Text = 'text';
    case Video = 'video';
    case Reading = 'reading';
    case ExternalLink = 'external_link';
    case LiveSession = 'live_session';
    case Quiz = 'quiz';
    case Assignment = 'assignment';
    case Practical = 'practical';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Video => 'Video',
            self::Reading => 'Reading',
            self::ExternalLink => 'External link',
            self::LiveSession => 'Live session',
            self::Quiz => 'Quiz',
            self::Assignment => 'Assignment',
            self::Practical => 'Practical activity',
        };
    }

    /**
     * Whether the lesson stands for an activity built by a later phase.
     */
    public function isActivity(): bool
    {
        return match ($this) {
            self::LiveSession, self::Quiz, self::Assignment, self::Practical => true,
            self::Text, self::Video, self::Reading, self::ExternalLink => false,
        };
    }

    /**
     * What an activity lesson says until its activity exists; null for the
     * other types. The English text is also the translation key.
     */
    public function placeholderNotice(): ?string
    {
        return match ($this) {
            self::LiveSession => 'The live session is not set up yet.',
            self::Quiz => 'The quiz is not set up yet.',
            self::Assignment => 'The assignment is not set up yet.',
            self::Practical => 'The practical activity is not set up yet.',
            self::Text, self::Video, self::Reading, self::ExternalLink => null,
        };
    }

    /**
     * Whether the lesson carries a web address.
     */
    public function hasLink(): bool
    {
        return $this === self::ExternalLink;
    }
}
