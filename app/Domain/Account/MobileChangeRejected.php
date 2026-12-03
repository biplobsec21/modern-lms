<?php

declare(strict_types=1);

namespace App\Domain\Account;

use App\Domain\DomainException;

class MobileChangeRejected extends DomainException
{
    public static function sameAsCurrentNumber(): self
    {
        return new self('Enter a mobile number that is different from your current one.');
    }
}
