<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Domain\DomainException;

class CannotRemoveMember extends DomainException
{
    public static function ownerOfOrganization(): self
    {
        return new self('The organization owner cannot be removed.');
    }

    public static function userOutranksYou(): self
    {
        return new self('You cannot remove a member whose role is above your own.');
    }
}
