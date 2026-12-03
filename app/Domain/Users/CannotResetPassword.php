<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Domain\DomainException;

class CannotResetPassword extends DomainException
{
    public static function ownPassword(): self
    {
        return new self('Change your own password from your security settings.');
    }

    public static function userOutranksYou(): self
    {
        return new self('You cannot reset the password of a user whose role is above your own.');
    }
}
