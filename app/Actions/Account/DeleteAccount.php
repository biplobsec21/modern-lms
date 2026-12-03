<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\AuditAction;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class DeleteAccount
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Delete the user's own account. The entry is a snapshot written before
     * the user is removed, so it still names them afterwards (AUD-01).
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->audit->recordPlatform(AuditAction::AccountDeleted, AuditSubject::for($user), actor: $user);

            $user->delete();
        });
    }
}
