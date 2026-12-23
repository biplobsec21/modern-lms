<?php

declare(strict_types=1);

namespace App\Actions\Resources;

use App\Enums\AuditAction;
use App\Models\LibraryResource;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\ResourceTag;
use App\Models\ResourceVersion;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Resources\ResourceRecords;
use Illuminate\Support\Facades\DB;

class DeleteResource
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Remove a resource from the library with its versions and tag links.
     * Its files are no longer in use and are left to the file cleanup; the
     * tags stay for whatever else uses them.
     */
    public function handle(User $actor, Organization $organization, LibraryResource $resource): void
    {
        DB::transaction(function () use ($actor, $organization, $resource): void {
            $resource = ResourceRecords::lock($resource);
            $subject = AuditSubject::for($resource);
            $versions = ResourceVersion::query()->where('resource_id', $resource->id)->get();
            $fileIds = $versions->pluck('media_file_id')->filter()->values()->all();

            ResourceTag::query()->where('resource_id', $resource->id)->get()->each->delete();
            $resource->forceFill(['current_version_id' => null])->save();
            $versions->each->delete();
            $resource->delete();

            MediaFile::query()->whereIn('id', $fileIds)->get()
                ->each(fn (MediaFile $file) => $file->forceFill(['attached_at' => null])->save());

            $this->audit->record(
                $organization,
                AuditAction::ResourceDeleted,
                $subject,
                metadata: ['kind' => $resource->kind->value, 'versions' => $versions->count()],
                actor: $actor,
            );
        });
    }
}
