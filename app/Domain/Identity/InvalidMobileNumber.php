<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\DomainException;

class InvalidMobileNumber extends DomainException
{
    public static function notAMobileNumber(): self
    {
        return new self('The mobile number is not a valid mobile number.');
    }
}
