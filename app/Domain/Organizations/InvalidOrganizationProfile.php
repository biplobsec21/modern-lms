<?php

declare(strict_types=1);

namespace App\Domain\Organizations;

use App\Domain\DomainException;

class InvalidOrganizationProfile extends DomainException
{
    public static function phone(): self
    {
        return new self('Enter a valid phone number.');
    }

    public static function timezone(): self
    {
        return new self('Choose a time zone from the list.');
    }

    public static function locale(): self
    {
        return new self('Choose a language from the list.');
    }
}
