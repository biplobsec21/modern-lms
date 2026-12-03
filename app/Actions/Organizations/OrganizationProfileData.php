<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

/**
 * The editable organization profile, as submitted (ORG-02, ORG-03).
 */
final readonly class OrganizationProfileData
{
    public function __construct(
        public string $name,
        public ?string $contactEmail,
        public ?string $contactPhone,
        public ?string $contactAddress,
        public string $timezone,
        public string $locale,
    ) {}
}
