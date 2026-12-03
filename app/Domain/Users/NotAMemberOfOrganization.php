<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Domain\DomainException;

class NotAMemberOfOrganization extends DomainException
{
    public static function actor(): self
    {
        return new self('You are not a member of this organization.');
    }

    public static function user(): self
    {
        return new self('This user is not a member of this organization.');
    }
}
