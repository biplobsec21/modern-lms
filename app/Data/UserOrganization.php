<?php

namespace App\Data;

/**
 * An organization as the signed-in user's pages see it. Carries public
 * identifiers only, never the internal id (TEN-11).
 */
readonly class UserOrganization
{
    /**
     * @param  list<array{name: string, label: string, system: bool}>  $roles  the roles held there
     */
    public function __construct(
        public string $publicId,
        public string $name,
        public string $slug,
        public array $roles,
        // Pages show dates in the organization's zone and its language (ORG-02).
        public string $timezone,
        public string $locale,
        public ?bool $isCurrent = null,
        // A signed link to the clean logo, or null for the initials mark (ORG-09).
        public ?string $logoUrl = null,
    ) {
        //
    }
}
