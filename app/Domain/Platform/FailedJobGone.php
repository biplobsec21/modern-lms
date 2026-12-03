<?php

declare(strict_types=1);

namespace App\Domain\Platform;

use App\Domain\DomainException;

/** The failed job was retried or forgotten by someone else first. */
final class FailedJobGone extends DomainException
{
    public static function make(): self
    {
        return new self('This failed job no longer exists.');
    }
}
