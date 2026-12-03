<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Enums\AuditAction;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class RemoveOrganizationLogo
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Remove the organization's logo (ORG-09). Navigation falls back to the
     * initials mark; the file and its bytes are deleted. Audited as a profile
     * update. Nothing happens when there is no logo.
     */
    public function handle(User $actor, Organization $organization): void
    {
        $removed = DB::transaction(function () use ($actor, $organization): ?MediaFile {
            $locked = Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $logo = $locked->logoFile;

            if ($logo === null) {
                return null;
            }

            $locked->forceFill(['logo_media_file_id' => null])->save();
            $organization->setRawAttributes($locked->getAttributes(), true);
            $organization->unsetRelation('logoFile');

            $this->audit->record(
                $organization,
                AuditAction::OrganizationUpdated,
                AuditSubject::for($organization),
                AuditChanges::between(['logo' => $logo->public_id], ['logo' => null]),
                actor: $actor,
            );

            $logo->delete();

            return $logo;
        });

        $removed?->deleteBytes();
    }
}
