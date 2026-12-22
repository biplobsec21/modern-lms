<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * A course's language is one of the configured course languages (CRS-02).
 */
final class UnknownCourseLanguage extends DomainException
{
    public static function make(): self
    {
        return new self('Choose one of the listed languages.');
    }
}
