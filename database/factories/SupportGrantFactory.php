<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SupportGrantEndReason;
use App\Enums\SupportGrantStatus;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportGrant>
 */
class SupportGrantFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * A pending request from a platform support person.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'requested_by' => User::factory()->platformStaff(),
            'reason' => 'Owner reports a problem with the settings page.',
            'duration_hours' => 4,
            'requested_at' => now(),
            'status' => SupportGrantStatus::Pending,
        ];
    }

    /**
     * Approved, active from now for its duration.
     */
    public function active(?User $approver = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SupportGrantStatus::Approved,
            'decided_by' => $approver?->id,
            'decided_at' => now(),
            'starts_at' => now(),
            'ends_at' => now()->addHours((int) ($attributes['duration_hours'] ?? 4)),
        ]);
    }

    /**
     * Approved, but its end time has passed.
     */
    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => SupportGrantStatus::Approved,
            'requested_at' => now()->subHours(6),
            'decided_at' => now()->subHours(5),
            'starts_at' => now()->subHours(5),
            'ends_at' => now()->subHour(),
        ]);
    }

    /**
     * Pending for longer than a request may wait.
     */
    public function lapsed(): static
    {
        return $this->state(fn () => [
            'requested_at' => now()->subHours(SupportGrant::PENDING_HOURS + 1),
        ]);
    }

    public function denied(): static
    {
        return $this->state(fn () => [
            'status' => SupportGrantStatus::Denied,
            'decided_at' => now(),
            'decision_note' => 'Please call us first.',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => SupportGrantStatus::Cancelled]);
    }

    public function ended(SupportGrantEndReason $reason = SupportGrantEndReason::Owner): static
    {
        return $this->active()->state(fn () => [
            'status' => SupportGrantStatus::Ended,
            'ended_at' => now(),
            'end_reason' => $reason,
        ]);
    }
}
