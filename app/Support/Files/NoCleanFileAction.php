<?php

declare(strict_types=1);

namespace App\Support\Files;

use App\Domain\Files\HandlesCleanFile;
use App\Models\MediaFile;

/**
 * For a purpose whose files are used by reference: once the file is clean,
 * whatever points at it can show it, and nothing needs to change.
 */
final class NoCleanFileAction implements HandlesCleanFile
{
    public function handleCleanFile(MediaFile $file): void {}
}
