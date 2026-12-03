<?php

declare(strict_types=1);

namespace App\Support\Access;

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission as PermissionRecord;
use Spatie\Permission\PermissionRegistrar;

/**
 * Writes the permission catalogue and the system role templates into the
 * tables of spatie/laravel-permission (ROL-01, ROL-02).
 *
 * The code is the source of truth: a permission no longer in the catalogue
 * is deleted (with its role links), and each template's permissions are set
 * to exactly what Permission::heldBy() says. Idempotent; runs from a
 * migration, from `lms:sync-permissions` on deploy and in the test
 * bootstrap. Organizations' custom roles keep their own choices, minus any
 * permission that no longer exists.
 */
final class SyncPermissions
{
    public const GUARD = 'web';

    public function __construct(private readonly PermissionRegistrar $registrar) {}

    /**
     * @return list<string> permission keys that were removed
     */
    public function run(): array
    {
        $removed = DB::transaction(function (): array {
            $keys = array_map(fn (Permission $permission) => $permission->value, Permission::cases());

            foreach ($keys as $key) {
                PermissionRecord::query()->firstOrCreate(['name' => $key, 'guard_name' => self::GUARD]);
            }

            $stale = PermissionRecord::query()->where('guard_name', self::GUARD)->whereNotIn('name', $keys)->pluck('name')->all();
            PermissionRecord::query()->where('guard_name', self::GUARD)->whereNotIn('name', $keys)->delete();

            foreach (SystemRole::cases() as $template) {
                $role = Role::query()->system()->where('name', $template->value)->where('guard_name', self::GUARD)->first()
                    ?? Role::query()->create(['name' => $template->value, 'guard_name' => self::GUARD, 'organization_id' => null]);

                $role->permissions()->sync(
                    PermissionRecord::query()
                        ->where('guard_name', self::GUARD)
                        ->whereIn('name', array_map(fn (Permission $permission) => $permission->value, $template->permissions()))
                        ->pluck('id')
                        ->all(),
                );
            }

            return array_values($stale);
        });

        $this->registrar->forgetCachedPermissions();

        return $removed;
    }
}
