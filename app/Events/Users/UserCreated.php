<?php

declare(strict_types=1);

namespace App\Events\Users;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An account was created in an organization. Never carries the password.
 */
class UserCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $userId,
        public readonly int $organizationId,
        public readonly ?int $actorId,
        public readonly string $role,
    ) {}
}
