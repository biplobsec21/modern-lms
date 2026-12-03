<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Domain\Auth\InitialPasswordRejected;
use App\Enums\AuditAction;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SetInitialPassword
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Replace the temporary password an administrator gave the user with one
     * the user chose, and lift the forced password change.
     *
     * The caller validates the strength of the new password. This action
     * enforces the business rules: only an account that still has to change
     * its password may do so without proving the current one, and the
     * temporary password cannot be kept.
     *
     * @throws InitialPasswordRejected
     */
    public function handle(User $user, string $password): User
    {
        return DB::transaction(function () use ($user, $password) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (! $user->must_change_password) {
                throw InitialPasswordRejected::changeNotRequired();
            }

            if (Hash::check($password, $user->password)) {
                throw InitialPasswordRejected::sameAsTemporaryPassword();
            }

            // Rotating the remember token ends "remember me" sessions that
            // were started with the temporary password.
            $user->forceFill([
                'password' => $password,
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->save();

            $this->audit->recordPlatform(AuditAction::InitialPasswordSet, AuditSubject::for($user), ['password' => ['from' => AuditChanges::REDACTED, 'to' => AuditChanges::REDACTED]], actor: $user);

            return $user;
        });
    }
}
