<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Domain\DomainException;

class EmailAddressTaken extends DomainException
{
    public static function byAnotherAccount(): self
    {
        return new self('This email address already belongs to an account.');
    }
}
