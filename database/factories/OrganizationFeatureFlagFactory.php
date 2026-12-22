<?php

namespace Database\Factories;

use App\Enums\Feature;
use App\Models\Organization;
use App\Models\OrganizationFeatureFlag;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationFeatureFlag>
 */
class OrganizationFeatureFlagFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'feature' => Feature::Gamification,
            'enabled' => true,
        ];
    }
}
