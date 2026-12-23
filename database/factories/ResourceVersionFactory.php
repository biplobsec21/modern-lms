<?php

namespace Database\Factories;

use App\Models\LibraryResource;
use App\Models\Organization;
use App\Models\ResourceVersion;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResourceVersion>
 */
class ResourceVersionFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'resource_id' => LibraryResource::factory(),
            'number' => 1,
            'label' => null,
            'published_on' => null,
            'identifier' => null,
            'media_file_id' => null,
            'file_name' => null,
            'file_extension' => null,
            'file_size' => null,
            'url' => null,
            'note' => null,
            'created_by' => null,
        ];
    }
}
