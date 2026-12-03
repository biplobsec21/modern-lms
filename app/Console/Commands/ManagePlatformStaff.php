<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Platform\GrantPlatformRole;
use App\Actions\Platform\RevokePlatformRole;
use App\Enums\PlatformRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lms:platform-staff
    {mobile : Mobile number of an existing account, local or international form}
    {role? : administrator or support}
    {--revoke : Take the platform role away}')]
#[Description('Grant or revoke a platform role (platform administrator or platform support)')]
class ManagePlatformStaff extends Command
{
    /**
     * Platform roles are granted only here, by an operator (ROL-12).
     */
    public function handle(GrantPlatformRole $grant, RevokePlatformRole $revoke): int
    {
        $mobile = (string) $this->argument('mobile');
        $user = User::findByMobile($mobile);

        if ($user === null) {
            $this->components->error("No account has the mobile number \"{$mobile}\". Create the account first.");

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $changed = $revoke->handle($user);

            $changed
                ? $this->components->info("{$user->name} no longer holds a platform role.")
                : $this->components->warn("{$user->name} holds no platform role.");

            return self::SUCCESS;
        }

        $role = PlatformRole::tryFrom((string) $this->argument('role'));

        if ($role === null) {
            $this->components->error('Give the role: administrator or support (or use --revoke).');

            return self::FAILURE;
        }

        $changed = $grant->handle($user, $role);

        if (! $changed) {
            $this->components->warn("{$user->name} already holds {$role->label()}.");

            return self::SUCCESS;
        }

        $this->components->info("{$user->name} now holds {$role->label()}.");

        if (! $user->hasConfirmedTwoFactor()) {
            $this->line('  They must set up two-factor authentication before the console opens.');
        }

        return self::SUCCESS;
    }
}
