<?php

declare(strict_types=1);

namespace App\Support\Editing;

use App\Domain\Editing\EditConflict;
use Illuminate\Database\Eloquent\Model;

/**
 * The change counter of a record that people edit in forms (`lock_version`;
 * openspec: edit-conflicts). An Action calls assertCurrent() after it has
 * re-read the record under the lock that serialises its writes, and bump()
 * when the save changed something. To give another record the same
 * protection: add the column, send it with the form, and make these two
 * calls.
 */
final class EditLock
{
    /**
     * Refuse a save based on an out-of-date copy. No counter means the
     * caller is code that does not edit a loaded copy (a seeder, a test),
     * and nothing is checked; forms always send one.
     *
     * @throws EditConflict
     */
    public static function assertCurrent(Model $record, ?int $loaded): void
    {
        if ($loaded !== null && $loaded !== (int) $record->getAttribute('lock_version')) {
            throw EditConflict::make();
        }
    }

    /**
     * Count one more change. Saves the record.
     */
    public static function bump(Model $record): void
    {
        $record->forceFill(['lock_version' => (int) $record->getAttribute('lock_version') + 1])->save();
    }
}
