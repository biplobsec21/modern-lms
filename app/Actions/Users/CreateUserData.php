<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Identity\MobileNumber;
use App\Enums\OrganizationRole;
use SensitiveParameter;

/**
 * Input for creating a user in an organization.
 */
final readonly class CreateUserData
{
    public function __construct(
        public string $name,
        public MobileNumber $mobile,
        public OrganizationRole $role,
        #[SensitiveParameter] public string $temporaryPassword,
        public ?string $email = null,
    ) {}
}
