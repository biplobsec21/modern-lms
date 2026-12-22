<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Domain\DomainException;

/**
 * Category names are unique within an organization, ignoring case.
 */
final class CategoryNameTaken extends DomainException
{
    public static function inOrganization(): self
    {
        return new self('This organization already has a category with that name.');
    }
}
