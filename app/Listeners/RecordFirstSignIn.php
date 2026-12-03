<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

class RecordFirstSignIn
{
    /**
     * Remember when a user signed in for the first time, by any method
     * (password, two-factor challenge or passkey). Later sign-ins leave it alone.
     */
    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || $user->first_signed_in_at !== null) {
            return;
        }

        $user->forceFill(['first_signed_in_at' => now()])->save();
    }
}
