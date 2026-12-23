<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * A lesson's body names an image the lesson may not use: one that does not
 * exist here, that failed its check, or that the person saving cannot see
 * (CRS-06, TEN-02). The message is the same for all three, so it tells
 * nobody whether an image exists.
 */
final class LessonImageNotUsable extends DomainException
{
    public static function make(): self
    {
        return new self('The lesson holds an image that cannot be used here. Remove it and try again.');
    }
}
