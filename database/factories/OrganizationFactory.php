<?php

namespace Database\Factories;

use App\Enums\OrganizationStatus;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'status' => OrganizationStatus::Active,
        ];
    }

    public function withContactDetails(): static
    {
        return $this->state(fn () => [
            'contact_email' => fake()->unique()->companyEmail(),
            'contact_phone' => '+88029660000',
            'contact_address' => fake()->address(),
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => OrganizationStatus::Suspended]);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => OrganizationStatus::Archived]);
    }

    public function trashed(): static
    {
        return $this->state(fn () => ['deleted_at' => now()]);
    }
}
