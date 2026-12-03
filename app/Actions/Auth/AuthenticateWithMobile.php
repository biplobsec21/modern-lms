<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthenticateWithMobile
{
    /**
     * Find the user who signs in with this mobile number and password.
     *
     * The number may be in local or international form. Anything that is not
     * a valid mobile number (an email address, for example) matches nobody.
     * Null is returned for an unknown number and for a wrong password alike,
     * so the caller cannot tell which part was wrong.
     */
    public function handle(string $mobile, string $password): ?User
    {
        $user = User::findByMobile($mobile);

        if ($user === null || ! Hash::check($password, $user->password)) {
            return null;
        }

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $password])->save();
        }

        return $user;
    }
}
