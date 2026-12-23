<?php

declare(strict_types=1);

namespace App\Actions\Courses;

/**
 * A course's details as submitted (CRS-02). Other records are named by
 * public identifier and resolved inside the organization by the Action.
 */
final readonly class CourseData
{
    /**
     * @param  string|null  $category  public identifier of a category
     * @param  string|null  $owner  public identifier of a member; null keeps the current owner, or names the actor on create
     * @param  list<array{id: string|null, statement: string}>  $outcomes  in order; an id keeps that outcome's identity
     * @param  list<string>  $tags
     * @param  list<string>  $prerequisites  public identifiers of courses
     * @param  list<string>|null  $instructors  public identifiers of members; null keeps the current instructors
     * @param  int|null  $lockVersion  the course's change counter as the form loaded it; null skips the edit-conflict check
     */
    public function __construct(
        public string $title,
        public string $code,
        public ?string $description = null,
        public ?string $level = null,
        public string $language = 'en',
        public ?int $durationMinutes = null,
        public ?string $category = null,
        public ?string $owner = null,
        public array $outcomes = [],
        public array $tags = [],
        public array $prerequisites = [],
        public ?array $instructors = [],
        public ?int $lockVersion = null,
    ) {}
}
