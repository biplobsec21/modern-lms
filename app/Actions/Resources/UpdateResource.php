<?php

declare(strict_types=1);

namespace App\Actions\Resources;

use App\Domain\Editing\EditConflict;
use App\Domain\Resources\InvalidResource;
use App\Domain\Resources\ResourceArchived;
use App\Enums\AuditAction;
use App\Models\LibraryResource;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Audit\ListChanges;
use App\Support\Editing\EditLock;
use App\Support\Resources\ResourceRecords;
use Illuminate\Support\Facades\DB;

class UpdateResource
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Change a resource's details, and the label, publication date and
     * ISBN or catalog number of its current version (RES-02). The kind, the
     * file, the address and earlier versions never change this way. A save
     * that changes nothing records nothing; one based on an out-of-date
     * copy is refused.
     *
     * @throws ResourceArchived
     * @throws EditConflict
     * @throws InvalidResource
     */
    public function handle(User $actor, Organization $organization, LibraryResource $resource, ResourceData $data): LibraryResource
    {
        return DB::transaction(function () use ($actor, $organization, $resource, $data): LibraryResource {
            $resource = ResourceRecords::lock($resource);

            if ($resource->isArchived()) {
                throw ResourceArchived::make();
            }

            EditLock::assertCurrent($resource, $data->lockVersion);

            $before = ResourceRecords::snapshot($resource);
            $version = $resource->currentVersion;

            $resource->fill(ResourceRecords::details($resource->kind, $data))->save();
            $version?->fill(ResourceRecords::edition($resource->kind, $data->label, $data->publishedOn, $data->identifier, $version->url))->save();
            ResourceRecords::syncTags($resource, $data->tags);

            $changes = ListChanges::between($before, ResourceRecords::snapshot($resource), ResourceRecords::LISTS, ResourceRecords::LONG);

            if ($changes !== []) {
                EditLock::bump($resource);

                $this->audit->record($organization, AuditAction::ResourceUpdated, AuditSubject::for($resource), $changes, actor: $actor);
            }

            return $resource;
        });
    }
}
