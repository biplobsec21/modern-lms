<?php

declare(strict_types=1);

namespace App\Actions\CourseOutline;

use App\Enums\LessonType;

/**
 * A lesson's fields as submitted (CRS-05, CRS-06).
 */
final readonly class LessonData
{
    /**
     * @param  list<string>  $objectives  in order
     * @param  array<array-key, mixed>|null  $body  a rich-text document as sent; the Action cleans it
     * @param  string|null  $url  kept for an external link lesson only
     */
    public function __construct(
        public string $title,
        public LessonType $type = LessonType::Text,
        public ?int $estimatedMinutes = null,
        public array $objectives = [],
        public ?array $body = null,
        public ?string $instructorGuidance = null,
        public ?string $url = null,
    ) {}
}
