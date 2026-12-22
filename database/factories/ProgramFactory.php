<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Program;
use App\Models\User;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'title' => 'Program '.fake()->unique()->numerify('####'),
            'code' => strtoupper(fake()->unique()->bothify('P??-##')),
            'description' => null,
            'owner_id' => User::factory(),
        ];
    }
}
