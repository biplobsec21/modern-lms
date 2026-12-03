<?php

declare(strict_types=1);

namespace App\Events\Account;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A user replaced their own mobile number after verifying the new one.
 */
class MobileNumberChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $userId,
        public readonly string $previousMobile,
        public readonly string $mobile,
    ) {}
}
