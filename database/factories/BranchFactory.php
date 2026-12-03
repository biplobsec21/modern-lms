<?php

namespace Database\Factories;

use App\Enums\BranchStatus;
use App\Models\Branch;
use App\Models\Organization;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->city().' Campus',
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'status' => BranchStatus::Active,
        ];
    }
}
