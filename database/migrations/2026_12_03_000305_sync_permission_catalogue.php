<?php

use App\Support\Access\SyncPermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * Writes the permission catalogue and the system role templates (ROL-01,
 * ROL-02). Later catalogue changes are applied by `lms:sync-permissions` on
 * deploy; this migration makes every fresh database (and the test database)
 * start with them.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(SyncPermissions::class)->run();
    }

    public function down(): void
    {
        // The tables are dropped by the previous migration.
    }
};
