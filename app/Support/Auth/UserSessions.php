<?php

declare(strict_types=1);

namespace App\Support\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * The stored sign-in sessions of a user (database session driver).
 *
 * Both methods run on the session connection, so call them inside the caller's
 * transaction only when both use the same connection (the default).
 */
class UserSessions
{
    /**
     * Sign the user out everywhere by removing their stored sessions. The
     * caller rotates the remember token along with the credential it replaces.
     */
    public function end(int $userId): void
    {
        $this->delete($userId);
    }

    /**
     * After a change to how an account signs in: end every other session and
     * remembered sign-in, and keep this device signed in (ACC-11).
     *
     * An account has one remember token, so rotating it forgets every
     * remembered device; this one is given a new cookie if it had one.
     */
    public function endOthers(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        $this->delete($user->id, keep: Session::getId());

        $this->rememberThisDeviceAgain($user);
    }

    private function delete(int $userId, ?string $keep = null): void
    {
        $connection = config('session.connection');
        $connection = is_string($connection) ? $connection : null;
        $table = config('session.table', 'sessions');

        if (! is_string($table) || ! Schema::connection($connection)->hasTable($table)) {
            return;
        }

        DB::connection($connection)->table($table)
            ->where('user_id', $userId)
            ->when($keep !== null, fn ($query) => $query->where('id', '!=', $keep))
            ->delete();
    }

    /**
     * Queue a fresh "remember me" cookie when the signed-in request carried
     * one. SessionGuard builds it only while signing in, which would record a
     * new sign-in, so the same value is built here.
     */
    private function rememberThisDeviceAgain(User $user): void
    {
        $guard = Auth::guard('web');

        if ($guard->id() !== $user->id
            || blank(request()->cookies->get($guard->getRecallerName()))) {
            return;
        }

        $cookies = $guard->getCookieJar();

        $cookies->queue($cookies->make(
            $guard->getRecallerName(),
            $user->id.'|'.$user->getRememberToken().'|'.$guard->hashPasswordForCookie($user->getAuthPassword()),
            config()->integer('auth.guards.web.remember', 576000),
        ));
    }
}
