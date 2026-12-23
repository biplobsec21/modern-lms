<?php

declare(strict_types=1);

namespace App\Actions\Resources;

use App\Actions\Files\StoreUpload;
use App\Domain\Editing\EditConflict;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Domain\Resources\InvalidResource;
use App\Domain\Resources\ResourceArchived;
use App\Domain\Resources\ResourceRules;
use App\Enums\AuditAction;
use App\Enums\ResourceKind;
use App\Enums\ResourceType;
use App\Models\LibraryResource;
use App\Models\Organization;
use App\Models\ResourceVersion;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Editing\EditLock;
use App\Support\Resources\ResourceRecords;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SupersedeResource
{
    public function __construct(
        private readonly StoreUpload $storeUpload,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Give a resource a new version: a new file, a new address or a new
     * edition, with a note on what changed (RES-05). The new version is
     * numbered one higher and becomes the current one; earlier versions
     * stay as they were. When anything is refused, the resource keeps its
     * current version.
     *
     * @throws ResourceArchived
     * @throws EditConflict
     * @throws InvalidResource
     * @throws UploadRefused
     */
    public function handle(User $actor, Organization $organization, LibraryResource $resource, ResourceVersionData $data, ?UploadedFile $upload = null): LibraryResource
    {
        return DB::transaction(function () use ($actor, $organization, $resource, $data, $upload): LibraryResource {
            $resource = ResourceRecords::lock($resource);

            if ($resource->isArchived()) {
                throw ResourceArchived::make();
            }

            EditLock::assertCurrent($resource, $data->lockVersion);

            $kind = $resource->kind;
            $note = ResourceRecords::text($data->note);
            $address = $kind === ResourceKind::Link ? ResourceRecords::line($data->url) : null;
            $edition = ResourceRecords::edition($kind, $data->label, $data->publishedOn, $data->identifier, $address);
            ResourceRules::note($note);

            // Only a file resource has a file; anything sent with another kind is left alone.
            $upload = $kind === ResourceKind::File ? ($upload ?? throw InvalidResource::fileMissing()) : null;
            $file = $upload === null ? null : $this->storeUpload->handle($actor, $organization, FilePurpose::Resource, $upload);

            if ($file !== null) {
                ResourceRecords::keep($file);
            }

            $version = ResourceVersion::query()->create([
                'organization_id' => $organization->id,
                'resource_id' => $resource->id,
                'number' => (int) ResourceVersion::query()->where('resource_id', $resource->id)->max('number') + 1,
                ...$edition,
                'media_file_id' => $file?->id,
                'file_name' => $file?->original_name,
                'file_extension' => $file?->extension,
                'file_size' => $file?->size,
                'url' => $address,
                'note' => $note,
                'created_by' => $actor->id,
            ]);

            $resource->forceFill([
                'current_version_id' => $version->id,
                'type' => $file !== null ? ResourceType::ofFile($file->extension) : $resource->type,
            ])->save();
            EditLock::bump($resource);

            $this->audit->record(
                $organization,
                AuditAction::ResourceSuperseded,
                AuditSubject::for($resource),
                reason: $note,
                metadata: array_filter(ResourceRecords::versionSnapshot($version), fn (mixed $value): bool => $value !== null),
                actor: $actor,
            );

            // The caller reads the new version without another query.
            return $resource->unsetRelations()->setRelation('currentVersion', $version);
        });
    }
}
