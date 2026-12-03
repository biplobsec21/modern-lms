<?php

declare(strict_types=1);

namespace App\Events\Users;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An administrator set a new temporary password for a user. Never carries the password.
 */
class UserPasswordReset implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $organizationId,
        public readonly int $userId,
        public readonly int $actorId,
    ) {}
}
