<?php

declare(strict_types=1);

namespace App\Events\Users;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A user's role in an organization was changed.
 */
class UserRoleChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $organizationId,
        public readonly int $userId,
        public readonly int $actorId,
        public readonly string $previousRole,
        public readonly string $role,
    ) {}
}
