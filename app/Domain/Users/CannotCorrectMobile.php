<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Domain\DomainException;

class CannotCorrectMobile extends DomainException
{
    public static function alreadySignedIn(): self
    {
        return new self('This user has already signed in; they must change their own mobile number.');
    }
}
