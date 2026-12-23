<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * An external link lesson needs a plain web address (CRS-05).
 */
final class InvalidLessonLink extends DomainException
{
    public static function make(): self
    {
        return new self('Enter a web address that starts with http:// or https://.');
    }
}
