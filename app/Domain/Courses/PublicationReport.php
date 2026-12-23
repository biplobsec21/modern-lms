<?php

declare(strict_types=1);

namespace App\Domain\Courses;

/**
 * What stands between a course and publication (CRS-08): blockers, each
 * naming what is missing, and warnings that do not block.
 */
final readonly class PublicationReport
{
    public const string DESCRIPTION_MISSING = 'description_missing';

    public const string OUTCOMES_MISSING = 'outcomes_missing';

    public const string OWNER_MISSING = 'owner_missing';

    public const string MODULES_MISSING = 'modules_missing';

    public const string MODULE_EMPTY = 'module_empty';

    public const string LESSON_BODY_MISSING = 'lesson_body_missing';

    public const string LESSON_IMAGE_NOT_CLEAN = 'lesson_image_not_clean';

    public const string ACTIVITIES_NOT_SET_UP = 'activities_not_set_up';

    public const string ACCESSIBILITY_PROBLEMS = 'accessibility_problems';

    /** What the person is told, as English translation keys. */
    public const array MESSAGES = [
        self::DESCRIPTION_MISSING => 'The course has no description.',
        self::OUTCOMES_MISSING => 'The course has no outcome.',
        self::OWNER_MISSING => 'The course has no owner who is an active member.',
        self::MODULES_MISSING => 'The course has no module.',
        self::MODULE_EMPTY => 'The module ":name" has no lesson.',
        self::LESSON_BODY_MISSING => 'The lesson ":name" has no content.',
        self::LESSON_IMAGE_NOT_CLEAN => 'An image in the lesson ":name" has not passed its check.',
        self::ACTIVITIES_NOT_SET_UP => 'Lessons with an activity that is not set up yet: :count.',
        self::ACCESSIBILITY_PROBLEMS => 'Lessons with accessibility problems: :count.',
    ];

    /**
     * @param  list<array{code: string, name: string}>  $blockers  in the order of the outline
     * @param  list<array{code: string, count: int}>  $warnings
     */
    public function __construct(
        public array $blockers = [],
        public array $warnings = [],
    ) {}

    public function isReady(): bool
    {
        return $this->blockers === [];
    }
}
