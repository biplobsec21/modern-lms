<?php

declare(strict_types=1);

namespace App\Support\Auth;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The stored sign-in sessions of a user (database session driver).
 */
class UserSessions
{
    /**
     * Sign the user out everywhere by removing their stored sessions.
     *
     * Runs on the session connection, so call it inside the caller's
     * transaction only when both use the same connection (the default).
     */
    public function end(int $userId): void
    {
        $connection = config('session.connection');
        $connection = is_string($connection) ? $connection : null;
        $table = config('session.table', 'sessions');

        if (! is_string($table) || ! Schema::connection($connection)->hasTable($table)) {
            return;
        }

        DB::connection($connection)->table($table)->where('user_id', $userId)->delete();
    }
}
