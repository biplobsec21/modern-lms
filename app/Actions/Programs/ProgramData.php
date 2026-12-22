<?php

declare(strict_types=1);

namespace App\Actions\Programs;

/**
 * A program's details as submitted (CRS-03). Courses and the owner are
 * named by public identifier and resolved inside the organization.
 */
final readonly class ProgramData
{
    /**
     * @param  string  $sequencing  a value of App\Enums\ProgramSequencing
     * @param  string|null  $owner  public identifier of a member; null keeps the current owner, or names the actor on create
     * @param  list<array{id: string|null, statement: string}>  $outcomes  in order; an id keeps that outcome's identity
     * @param  list<array{id: string, required: bool}>  $courses  in order
     */
    public function __construct(
        public string $title,
        public string $code,
        public ?string $description = null,
        public string $sequencing = 'any_order',
        public int $electivesRequired = 0,
        public ?string $owner = null,
        public array $outcomes = [],
        public array $courses = [],
    ) {}
}
