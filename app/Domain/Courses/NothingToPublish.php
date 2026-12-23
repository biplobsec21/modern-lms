<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * The working copy is the same as the latest version, so a new version
 * would be a copy of it (CRS-09).
 */
final class NothingToPublish extends DomainException
{
    public static function make(): self
    {
        return new self('There is nothing to publish: the course has not changed since its latest version.');
    }
}
