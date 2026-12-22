<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\AuditAction;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Auth\UserSessions;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

class ChangePassword
{
    public function __construct(
        private readonly UserSessions $sessions,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Change the user's own password and end their other sessions (ACC-11).
     * The caller checks the current password and the strength of the new one.
     */
    public function handle(User $user, #[SensitiveParameter] string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->update(['password' => $password]);

            $this->sessions->endOthers($user);

            $this->audit->recordPlatform(
                AuditAction::PasswordChanged,
                AuditSubject::for($user),
                ['password' => ['from' => AuditChanges::REDACTED, 'to' => AuditChanges::REDACTED]],
                metadata: ['sessions_ended' => true],
                actor: $user,
            );
        });
    }
}
