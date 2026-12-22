<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Access\AccessDenied;
use App\Domain\Users\CannotResetPassword;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\AuditAction;
use App\Events\Users\UserPasswordReset;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\Users\TemporaryPasswordSet;
use App\Support\Access\Guard;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Auth\UserSessions;
use App\Support\Tenancy\AccountOwnership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SensitiveParameter;

class ResetUserPassword
{
    public function __construct(
        private readonly Guard $guard,
        private readonly AccountOwnership $ownership,
        private readonly UserSessions $sessions,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Give a user a new temporary password, end their sessions and tell them.
     * Only for an account that is the organization's alone (ACC-03).
     *
     * The caller authorizes the actor; this action enforces the business
     * rules. The user must choose their own password at next sign-in.
     *
     * @throws AccessDenied
     * @throws NotAMemberOfOrganization
     * @throws CannotResetPassword
     */
    public function handle(User $actor, Organization $organization, User $target, #[SensitiveParameter] string $temporaryPassword): User
    {
        if ($actor->is($target)) {
            throw CannotResetPassword::ownPassword();
        }

        $this->guard->assertCanManage($actor, $organization, $target);

        return DB::transaction(function () use ($actor, $organization, $target, $temporaryPassword): User {
            $user = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            $this->ownership->assertSoleTo($user, $organization);

            $user->forceFill([
                'password' => $temporaryPassword,
                'must_change_password' => true,
                'remember_token' => Str::random(60),
            ])->save();

            $this->sessions->end($user->id);

            $this->audit->record(
                $organization,
                AuditAction::UserPasswordReset,
                AuditSubject::for($user),
                ['password' => ['from' => AuditChanges::REDACTED, 'to' => AuditChanges::REDACTED]],
                metadata: ['sessions_ended' => true, 'must_change_password' => true],
                actor: $actor,
            );

            UserPasswordReset::dispatch($organization->id, $user->id, $actor->id);

            $notification = (new TemporaryPasswordSet($organization->name))->locale($organization->locale);

            DB::afterCommit(fn () => $user->notify($notification));

            return $user;
        });
    }
}
