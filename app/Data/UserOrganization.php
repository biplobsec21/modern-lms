<?php

namespace App\Data;

/**
 * An organization as the signed-in user's pages see it. Carries public
 * identifiers only, never the internal id (TEN-11).
 */
readonly class UserOrganization
{
    public function __construct(
        public string $publicId,
        public string $name,
        public string $slug,
        public ?string $role,
        public ?string $roleLabel,
        public ?bool $isCurrent = null,
    ) {
        //
    }
}
