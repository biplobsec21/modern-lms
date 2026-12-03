<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Enums\AuditAction;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

/**
 * Takes a person's platform role away (ROL-12). The role is read from the
 * database on every request, so it stops working on their next request.
 */
class RevokePlatformRole
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * @return bool whether anything changed
     */
    public function handle(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $previous = $user->platform_role;

            if ($previous === null) {
                return false;
            }

            $user->forceFill(['platform_role' => null])->save();

            $this->audit->recordPlatform(
                AuditAction::PlatformRoleRevoked,
                AuditSubject::for($user),
                AuditChanges::between(['platform_role' => $previous], ['platform_role' => null]),
            );

            return true;
        });
    }
}
