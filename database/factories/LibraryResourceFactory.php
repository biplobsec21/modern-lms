<?php

namespace Database\Factories;

use App\Enums\ResourceKind;
use App\Enums\ResourceType;
use App\Models\LibraryResource;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\ResourceVersion;
use App\Models\User;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A library resource with its first version: a link unless a state says
 * otherwise. Test setup only; the application adds resources through
 * AddResource.
 *
 * @extends Factory<LibraryResource>
 */
class LibraryResourceFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'title' => 'Resource '.fake()->unique()->numerify('####'),
            'author' => null,
            'description' => null,
            'language' => null,
            'audience' => null,
            'rights_note' => null,
        ];
    }

    public function configure(): static
    {
        return $this
            ->afterMaking(function (LibraryResource $resource): void {
                $resource->forceFill([
                    'kind' => $resource->kind ?? ResourceKind::Link,
                    'type' => $resource->type ?? ResourceType::Link,
                ]);
            })
            ->afterCreating(function (LibraryResource $resource): void {
                // A file resource gets its first version from withFile().
                if ($resource->current_version_id !== null || $resource->kind === ResourceKind::File) {
                    return;
                }

                $version = ResourceVersion::factory()->create([
                    'organization_id' => $resource->organization_id,
                    'resource_id' => $resource->id,
                    'number' => 1,
                    'url' => $resource->kind === ResourceKind::Link ? 'https://example.org/'.$resource->public_id : null,
                    'identifier' => $resource->kind === ResourceKind::Reference ? '978-0-13-468599-1' : null,
                    'created_by' => $resource->added_by,
                ]);

                $resource->forceFill(['current_version_id' => $version->id])->save();
            });
    }

    public function addedBy(User $user): static
    {
        return $this->afterMaking(fn (LibraryResource $resource) => $resource->forceFill(['added_by' => $user->id]));
    }

    public function reference(): static
    {
        return $this->afterMaking(fn (LibraryResource $resource) => $resource->forceFill([
            'kind' => ResourceKind::Reference,
            'type' => ResourceType::Reference,
        ]));
    }

    public function archived(): static
    {
        return $this->afterMaking(fn (LibraryResource $resource) => $resource->forceFill(['archived_at' => now()]));
    }

    /**
     * A file resource whose first version points at the given stored file.
     */
    public function withFile(MediaFile $file): static
    {
        return $this
            ->afterMaking(fn (LibraryResource $resource) => $resource->forceFill([
                'kind' => ResourceKind::File,
                'type' => ResourceType::ofFile($file->extension),
            ]))
            ->afterCreating(function (LibraryResource $resource) use ($file): void {
                $version = ResourceVersion::factory()->create([
                    'organization_id' => $resource->organization_id,
                    'resource_id' => $resource->id,
                    'number' => 1,
                    'media_file_id' => $file->id,
                    'file_name' => $file->original_name,
                    'file_extension' => $file->extension,
                    'file_size' => $file->size,
                    'created_by' => $resource->added_by,
                ]);

                $resource->forceFill(['current_version_id' => $version->id])->save();
            });
    }
}
