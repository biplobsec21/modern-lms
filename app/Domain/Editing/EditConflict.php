<?php

declare(strict_types=1);

namespace App\Domain\Editing;

use App\Domain\DomainException;

/**
 * A save was based on a copy of the record that is no longer the latest:
 * someone else saved it in the meantime. Nothing is overwritten; the person
 * is told and chooses what to do (openspec: edit-conflicts).
 */
final class EditConflict extends DomainException
{
    public static function make(): self
    {
        return new self('Someone else changed this while you were editing. Nothing was saved.');
    }
}
