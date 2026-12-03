<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Domain\DomainException;

class CannotChangeRole extends DomainException
{
    public static function ownRole(): self
    {
        return new self('You cannot change your own role.');
    }

    public static function ownerOfOrganization(): self
    {
        return new self('The role of the organization owner cannot be changed.');
    }

    public static function userOutranksYou(): self
    {
        return new self('You cannot change the role of a user whose role is above your own.');
    }
}
