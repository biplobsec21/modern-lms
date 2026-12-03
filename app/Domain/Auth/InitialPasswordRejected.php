<?php

declare(strict_types=1);

namespace App\Domain\Auth;

use App\Domain\DomainException;

class InitialPasswordRejected extends DomainException
{
    public static function changeNotRequired(): self
    {
        return new self('Your password has already been set. Change it from your security settings.');
    }

    public static function sameAsTemporaryPassword(): self
    {
        return new self('Choose a password that is different from your temporary password.');
    }
}
