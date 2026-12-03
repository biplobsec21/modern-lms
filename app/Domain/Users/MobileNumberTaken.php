<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Domain\DomainException;

class MobileNumberTaken extends DomainException
{
    public static function byAnotherAccount(): self
    {
        return new self('This mobile number already belongs to an account.');
    }
}
