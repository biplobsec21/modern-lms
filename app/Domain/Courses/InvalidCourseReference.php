<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * A course may only point at records of its own organization: its
 * category, its prerequisites and its own outcomes (TEN-06).
 */
final class InvalidCourseReference extends DomainException
{
    public const string CATEGORY = 'The category is not one of this organization.';

    public const string PREREQUISITE = 'Every prerequisite must be a course of this organization.';

    /**
     * The form field the refusal belongs to.
     */
    public function field(): string
    {
        return match ($this->getMessage()) {
            self::CATEGORY => 'category',
            self::PREREQUISITE => 'prerequisites',
            default => 'outcomes',
        };
    }

    public static function category(): self
    {
        return new self(self::CATEGORY);
    }

    public static function prerequisite(): self
    {
        return new self(self::PREREQUISITE);
    }

    public static function outcome(): self
    {
        return new self('An outcome does not belong to this course.');
    }
}
