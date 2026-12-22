<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * An instructor is an active member who may view courses (CRS-02).
 */
final class IneligibleInstructor extends DomainException
{
    public static function make(): self
    {
        return new self('Every instructor must be an active member who can view courses.');
    }
}
