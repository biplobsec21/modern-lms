<?php

namespace Database\Factories;

use App\Enums\Feature;
use App\Models\PlatformFeatureFlag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlatformFeatureFlag>
 */
class PlatformFeatureFlagFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'feature' => Feature::Gamification,
            'enabled' => true,
            'locked' => false,
        ];
    }

    public function locked(): static
    {
        return $this->state(['locked' => true]);
    }
}
