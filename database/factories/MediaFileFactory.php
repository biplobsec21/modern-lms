<?php

namespace Database\Factories;

use App\Domain\Files\FilePurpose;
use App\Enums\ScanState;
use App\Models\MediaFile;
use App\Models\Organization;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Records only: tests that need bytes put them on the faked "files" disk at
 * the record's path.
 *
 * @extends Factory<MediaFile>
 */
class MediaFileFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'uploaded_by' => null,
            'purpose' => FilePurpose::OrganizationLogo,
            'disk' => 'files',
            'path' => 'organizations/test/logos/'.Str::lower((string) Str::ulid()).'.png',
            'original_name' => 'logo.png',
            'extension' => 'png',
            'mime_type' => 'image/png',
            'size' => 1024,
            'checksum' => hash('sha256', Str::random(32)),
            'scan_state' => ScanState::Pending,
        ];
    }

    public function pending(): static
    {
        return $this->state(['scan_state' => ScanState::Pending, 'checked_at' => null]);
    }

    public function clean(): static
    {
        return $this->state(['scan_state' => ScanState::Clean, 'checked_at' => now()]);
    }

    public function infected(string $signature = 'Eicar-Test-Signature'): static
    {
        return $this->state(['scan_state' => ScanState::Infected, 'scan_detail' => $signature, 'checked_at' => now()]);
    }

    public function rejected(string $reason = 'Type does not match'): static
    {
        return $this->state(['scan_state' => ScanState::Rejected, 'scan_detail' => $reason, 'checked_at' => now()]);
    }

    public function attached(): static
    {
        return $this->clean()->state(['attached_at' => now()]);
    }
}
