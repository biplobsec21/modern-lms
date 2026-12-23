<?php

declare(strict_types=1);

namespace App\Actions\Resources;

use App\Actions\Files\StoreUpload;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Domain\Resources\InvalidResource;
use App\Enums\AuditAction;
use App\Enums\ResourceKind;
use App\Enums\ResourceType;
use App\Models\LibraryResource;
use App\Models\Organization;
use App\Models\ResourceVersion;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Audit\ListChanges;
use App\Support\Resources\ResourceRecords;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class AddResource
{
    public function __construct(
        private readonly StoreUpload $storeUpload,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Add a file, a link or a catalog reference to the organization's
     * library, with its first version (RES-01, RES-02). A file is stored
     * pending its check and cannot be downloaded until it is clean
     * (RES-09). When anything is refused, nothing is stored.
     *
     * @throws InvalidResource
     * @throws UploadRefused
     */
    public function handle(User $actor, Organization $organization, ResourceKind $kind, ResourceData $data, ?UploadedFile $upload = null): LibraryResource
    {
        $details = ResourceRecords::details($kind, $data);
        $address = $kind === ResourceKind::Link ? ResourceRecords::line($data->url) : null;
        $edition = ResourceRecords::edition($kind, $data->label, $data->publishedOn, $data->identifier, $address);

        // Only a file resource has a file; anything sent with another kind is left alone.
        $upload = $kind === ResourceKind::File ? ($upload ?? throw InvalidResource::fileMissing()) : null;

        return DB::transaction(function () use ($actor, $organization, $kind, $data, $upload, $details, $address, $edition): LibraryResource {
            $file = $upload === null ? null : $this->storeUpload->handle($actor, $organization, FilePurpose::Resource, $upload);

            if ($file !== null) {
                ResourceRecords::keep($file);
            }

            $resource = new LibraryResource(['organization_id' => $organization->id, ...$details]);
            $resource->forceFill([
                'kind' => $kind,
                'type' => match ($kind) {
                    ResourceKind::File => ResourceType::ofFile($file->extension),
                    ResourceKind::Link => ResourceType::Link,
                    ResourceKind::Reference => ResourceType::Reference,
                },
                'added_by' => $actor->id,
            ])->save();

            $version = ResourceVersion::query()->create([
                'organization_id' => $organization->id,
                'resource_id' => $resource->id,
                'number' => 1,
                ...$edition,
                'media_file_id' => $file?->id,
                'file_name' => $file?->original_name,
                'file_extension' => $file?->extension,
                'file_size' => $file?->size,
                'url' => $address,
                'created_by' => $actor->id,
            ]);

            $resource->forceFill(['current_version_id' => $version->id])->save();
            ResourceRecords::syncTags($resource, $data->tags);

            $this->audit->record(
                $organization,
                AuditAction::ResourceCreated,
                AuditSubject::for($resource),
                ListChanges::between([], ResourceRecords::snapshot($resource), ResourceRecords::LISTS, ResourceRecords::LONG),
                actor: $actor,
            );

            return $resource;
        });
    }
}
