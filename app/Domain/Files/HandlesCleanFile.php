<?php

declare(strict_types=1);

namespace App\Domain\Files;

use App\Models\MediaFile;

/**
 * Puts a file to use once its check is clean, for example making it the
 * organization's logo. Runs in the file's organization, after the check has
 * committed.
 */
interface HandlesCleanFile
{
    public function handleCleanFile(MediaFile $file): void;
}
