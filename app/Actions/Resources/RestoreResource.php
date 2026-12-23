<?php

declare(strict_types=1);

namespace App\Actions\Resources;

use App\Enums\AuditAction;
use App\Models\LibraryResource;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Editing\EditLock;
use App\Support\Resources\ResourceRecords;
use Illuminate\Support\Facades\DB;

class RestoreResource
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Bring an archived resource back into the library. Restoring one that
     * is not archived does nothing.
     */
    public function handle(User $actor, Organization $organization, LibraryResource $resource): LibraryResource
    {
        return DB::transaction(function () use ($actor, $organization, $resource): LibraryResource {
            $resource = ResourceRecords::lock($resource);

            if (! $resource->isArchived()) {
                return $resource;
            }

            $resource->forceFill(['archived_at' => null])->save();
            EditLock::bump($resource);

            $this->audit->record($organization, AuditAction::ResourceRestored, AuditSubject::for($resource), actor: $actor);

            return $resource;
        });
    }
}
