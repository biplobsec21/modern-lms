<?php

declare(strict_types=1);

namespace App\Support\Files;

use App\Models\MediaFile;
use App\Models\Organization;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Signed download links (SEC-08). A link names only the organization's slug,
 * the file's public identifier, the expiry and the signature, never a
 * storage path (TEN-11).
 *
 * The expiry is counted from the start of the current minute, so a link
 * stays valid for between 4 and 5 minutes and the same link is issued for a
 * whole minute, which lets the browser cache what it downloads.
 */
final class FileUrls
{
    public function download(Organization $organization, MediaFile $file): string
    {
        return URL::temporarySignedRoute(
            'organization.files.show',
            Carbon::createFromTimestamp(self::expiresAt()),
            ['organization' => $organization->slug, 'file' => $file->public_id],
        );
    }

    public static function expiresAt(): int
    {
        $now = now()->getTimestamp();

        return $now - ($now % 60) + (int) config('lms.files.link_lifetime');
    }
}
