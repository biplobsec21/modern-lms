<?php

declare(strict_types=1);

namespace App\Events\Users;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An administrator corrected the mobile number of a user who had not signed in yet.
 */
class UserMobileCorrected implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $organizationId,
        public readonly int $userId,
        public readonly int $actorId,
    ) {}
}
