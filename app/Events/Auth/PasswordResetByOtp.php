<?php

declare(strict_types=1);

namespace App\Events\Auth;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A user set a new password after proving control of their mobile number
 * with a one-time passcode. Never carries the password or the passcode.
 */
class PasswordResetByOtp implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly int $userId) {}
}
