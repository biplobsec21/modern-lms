<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Enums\AuditAction;
use App\Enums\PlatformRole;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

/**
 * Gives a person a platform role, or changes the one they hold (ROL-12).
 *
 * Operator-only: called from the lms:platform-staff command, never from a
 * request, so the entry names the system as actor.
 */
class GrantPlatformRole
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * @return bool whether anything changed
     */
    public function handle(User $user, PlatformRole $role): bool
    {
        return DB::transaction(function () use ($user, $role): bool {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $previous = $user->platform_role;

            if ($previous === $role) {
                return false;
            }

            $user->forceFill(['platform_role' => $role])->save();

            $this->audit->recordPlatform(
                AuditAction::PlatformRoleGranted,
                AuditSubject::for($user),
                AuditChanges::between(['platform_role' => $previous], ['platform_role' => $role]),
            );

            return true;
        });
    }
}
