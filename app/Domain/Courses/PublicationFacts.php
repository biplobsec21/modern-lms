<?php

declare(strict_types=1);

namespace App\Domain\Courses;

/**
 * What the publication checks need to know that a course's content does not
 * say by itself (CRS-08).
 */
final readonly class PublicationFacts
{
    /**
     * @param  list<string>  $imagesNotClean  identifiers of image files that are still being checked or failed
     * @param  list<string>  $lessonsWithAccessibilityProblems  keys of the lessons the accessibility check reports
     */
    public function __construct(
        public bool $ownerIsActive = true,
        public array $imagesNotClean = [],
        public array $lessonsWithAccessibilityProblems = [],
    ) {}
}
