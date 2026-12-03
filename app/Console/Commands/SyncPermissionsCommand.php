<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Access\SyncPermissions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lms:sync-permissions')]
#[Description('Write the permission catalogue and system role templates to the database (ROL-01, ROL-02); run on every deploy')]
class SyncPermissionsCommand extends Command
{
    public function handle(SyncPermissions $sync): int
    {
        $removed = $sync->run();

        foreach ($removed as $key) {
            $this->components->warn("Removed permission [{$key}], which is no longer in the catalogue.");
        }

        $this->components->info('Permissions and system roles are in line with the code.');

        return self::SUCCESS;
    }
}
