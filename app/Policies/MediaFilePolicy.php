<?php

namespace App\Policies;

use App\Domain\Files\FilePurpose;
use App\Enums\Permission;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\ResourceVersion;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Courses\LessonImages;

/**
 * Who may download a stored file (RES-07, RES-09). Never a file of another
 * organization, never one that is not clean, and then whatever the file's
 * purpose allows. Each new purpose adds its rule here.
 */
class MediaFilePolicy
{
    public function __construct(private readonly Access $access) {}

    public function download(User $user, MediaFile $file, Organization $organization): bool
    {
        if ($file->organization_id !== $organization->id || ! $file->isDownloadable()) {
            return false;
        }

        return match ($file->purpose) {
            // The logo is shown in navigation to every active member.
            FilePurpose::OrganizationLogo => $user->belongsToOrganization($organization),
            // Its uploader until a lesson uses it, then whoever may view that lesson's course.
            FilePurpose::LessonImage => LessonImages::visibleTo($user, $organization, $file),
            // Whoever may view the library, while a version of a resource refers to it.
            FilePurpose::Resource => $this->access->allows($user, Permission::ViewResources, $organization)
                && ResourceVersion::query()->where('media_file_id', $file->id)->exists(),
        };
    }
}
