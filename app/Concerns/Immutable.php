<?php

declare(strict_types=1);

namespace App\Concerns;

use LogicException;

/**
 * For a record that is written once and never changed or deleted, such as a
 * published version of a course (CRS-09). Saving an existing record or
 * deleting one throws, whoever asks. tests/Arch/ImmutableTest.php keeps the
 * models that must use this on the list.
 */
trait Immutable
{
    public static function bootImmutable(): void
    {
        static::updating(fn () => throw new LogicException(static::class.' is written once and cannot be changed.'));
        static::deleting(fn () => throw new LogicException(static::class.' is written once and cannot be deleted.'));
    }
}
