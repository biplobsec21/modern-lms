<?php

declare(strict_types=1);

namespace App\Domain\Access;

use App\Domain\DomainException;

/**
 * A custom role's name must be unique in its organization and must not be
 * the name of a system role (ROL-03).
 */
final class RoleNameTaken extends DomainException
{
    public static function inOrganization(): self
    {
        return new self('This organization already has a role with that name.');
    }

    public static function bySystemRole(): self
    {
        return new self('That name belongs to a system role. Choose another name.');
    }
}
