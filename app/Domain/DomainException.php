<?php

declare(strict_types=1);

namespace App\Domain;

use RuntimeException;

/**
 * Base class for a business rule that was not satisfied.
 *
 * The message is written for the end user: it is an English translation key
 * (with optional `:placeholder` replacements) that the HTTP layer translates
 * and shows. Domain code only states the fact; it never builds a response.
 */
abstract class DomainException extends RuntimeException
{
    /**
     * @param  array<string, string|int>  $replacements
     */
    final public function __construct(string $message, private readonly array $replacements = [])
    {
        parent::__construct($message);
    }

    /**
     * Get the placeholder replacements for the user-facing message.
     *
     * @return array<string, string|int>
     */
    public function replacements(): array
    {
        return $this->replacements;
    }
}
