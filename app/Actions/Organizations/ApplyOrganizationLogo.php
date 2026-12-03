<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Domain\Files\FilePurpose;
use App\Domain\Files\HandlesCleanFile;
use App\Enums\AuditAction;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class ApplyOrganizationLogo implements HandlesCleanFile
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Make a clean logo upload the organization's logo (ORG-09). Only the
     * newest logo upload can win, so an older upload whose check finishes
     * late never replaces a newer one. The previous logo is deleted; the
     * change is audited as a profile update, by the uploader.
     */
    public function handleCleanFile(MediaFile $file): void
    {
        $previous = DB::transaction(function () use ($file): ?MediaFile {
            $organization = Organization::query()->lockForUpdate()->findOrFail($file->organization_id);
            $locked = MediaFile::query()->with('uploader')->lockForUpdate()->find($file->id);

            if ($locked === null || ! $locked->hasPassedCheck() || $locked->attached_at !== null) {
                return null;
            }

            $newest = MediaFile::query()
                ->where('purpose', FilePurpose::OrganizationLogo)
                ->orderByDesc('id')
                ->value('id');

            if ($newest !== $locked->id) {
                return null;
            }

            $previous = $organization->logoFile;

            $organization->forceFill(['logo_media_file_id' => $locked->id])->save();
            $locked->forceFill(['attached_at' => now()])->save();

            $this->audit->record(
                $organization,
                AuditAction::OrganizationUpdated,
                AuditSubject::for($organization),
                AuditChanges::between(['logo' => $previous?->public_id], ['logo' => $locked->public_id]),
                actor: $locked->uploader,
            );

            $previous?->delete();

            return $previous;
        });

        $previous?->deleteBytes();
    }
}
