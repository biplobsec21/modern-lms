<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Domain\DomainException;

class RoleNotAssignable extends DomainException
{
    public static function ownerRole(): self
    {
        return new self('The owner role cannot be assigned.');
    }

    public static function aboveYourOwn(): self
    {
        return new self('You cannot assign a role above your own.');
    }
}
