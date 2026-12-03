<?php

namespace App\Policies;

use App\Domain\Files\FilePurpose;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;

/**
 * Who may download a stored file (RES-07, RES-09). Never a file of another
 * organization, never one that is not clean, and then whatever the file's
 * purpose allows. Each new purpose adds its rule here.
 */
class MediaFilePolicy
{
    public function download(User $user, MediaFile $file, Organization $organization): bool
    {
        if ($file->organization_id !== $organization->id || ! $file->isDownloadable()) {
            return false;
        }

        return match ($file->purpose) {
            // The logo is shown in navigation to every active member.
            FilePurpose::OrganizationLogo => $user->belongsToOrganization($organization),
        };
    }
}
