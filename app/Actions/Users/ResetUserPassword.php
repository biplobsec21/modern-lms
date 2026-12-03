<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Users\CannotResetPassword;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Domain\Users\RoleAssignment;
use App\Events\Users\UserPasswordReset;
use App\Models\Team;
use App\Models\User;
use App\Support\Auth\UserSessions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SensitiveParameter;

class ResetUserPassword
{
    public function __construct(
        private readonly RoleAssignment $roles,
        private readonly UserSessions $sessions,
    ) {}

    /**
     * Give a user a new temporary password and end their sessions.
     *
     * The caller authorizes the actor; this action enforces the business
     * rules. The user must choose their own password at next sign-in.
     *
     * @throws NotAMemberOfOrganization
     * @throws CannotResetPassword
     */
    public function handle(User $actor, Team $team, User $target, #[SensitiveParameter] string $temporaryPassword): User
    {
        if ($actor->is($target)) {
            throw CannotResetPassword::ownPassword();
        }

        $actorRole = $actor->teamRole($team) ?? throw NotAMemberOfOrganization::actor();
        $targetRole = $target->teamRole($team) ?? throw NotAMemberOfOrganization::user();

        if ($this->roles->outranks($targetRole, $actorRole)) {
            throw CannotResetPassword::userOutranksYou();
        }

        return DB::transaction(function () use ($actor, $team, $target, $temporaryPassword): User {
            $user = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            $user->forceFill([
                'password' => $temporaryPassword,
                'must_change_password' => true,
                'remember_token' => Str::random(60),
            ])->save();

            $this->sessions->end($user->id);

            UserPasswordReset::dispatch($team->id, $user->id, $actor->id);

            return $user;
        });
    }
}
