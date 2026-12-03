<?php

declare(strict_types=1);

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * The data migration from membership roles to the permission package
 * (ROL-04): owner -> owner, admin -> administrator, member -> learner, and
 * back again. Schema changes commit on MariaDB, so this suite runs outside
 * the per-test transaction and leaves a freshly migrated, empty database.
 */

const ROLES_MIGRATION = 'database/migrations/2026_12_03_000310_move_roles_to_permission_tables.php';
const ROLES_MIGRATION_LATER = 'database/migrations/2026_12_03_000400_bind_invitations_to_invitees.php';

beforeEach(fn () => $this->artisan('migrate:fresh'));
afterEach(fn () => $this->artisan('migrate:fresh'));

it('moves membership and invitation roles to the package and back', function () {
    // Back to just before this migration: later ones are rolled back too.
    $this->artisan('migrate:rollback', ['--path' => ROLES_MIGRATION_LATER])->assertSuccessful();
    $this->artisan('migrate:rollback', ['--path' => ROLES_MIGRATION])->assertSuccessful();

    expect(Schema::hasColumn('organization_memberships', 'role'))->toBeTrue()
        ->and(Schema::hasColumn('invitations', 'role_id'))->toBeFalse();

    $organization = Organization::factory()->create();
    $people = [];

    foreach (['owner', 'admin', 'member'] as $role) {
        $people[$role] = User::factory()->create();

        DB::table('organization_memberships')->insert([
            'organization_id' => $organization->id,
            'user_id' => $people[$role]->id,
            'role' => $role,
            'status' => 'active',
        ]);
    }

    foreach (['admin', 'member'] as $role) {
        DB::table('invitations')->insert([
            'organization_id' => $organization->id,
            'public_id' => (string) Str::ulid(),
            'code' => Str::random(64),
            'email' => "{$role}@example.com",
            'role' => $role,
            'invited_by' => $people['owner']->id,
        ]);
    }

    $this->artisan('migrate', ['--path' => ROLES_MIGRATION])->assertSuccessful();

    $roleNames = DB::table('roles')->pluck('name', 'id');
    $held = DB::table('model_has_roles')->where('organization_id', $organization->id)->pluck('role_id', 'model_id');

    expect(Schema::hasColumn('organization_memberships', 'role'))->toBeFalse()
        ->and(Schema::hasColumn('invitations', 'role'))->toBeFalse()
        ->and($roleNames[$held[$people['owner']->id]])->toBe('owner')
        ->and($roleNames[$held[$people['admin']->id]])->toBe('administrator')
        ->and($roleNames[$held[$people['member']->id]])->toBe('learner')
        ->and(DB::table('invitations')->orderBy('email')->pluck('role_id')->map(fn ($id) => $roleNames[$id])->all())
        ->toBe(['administrator', 'learner']);

    $this->artisan('migrate:rollback', ['--path' => ROLES_MIGRATION])->assertSuccessful();

    expect(DB::table('organization_memberships')->orderBy('id')->pluck('role')->all())->toBe(['owner', 'admin', 'member'])
        ->and(DB::table('invitations')->orderBy('email')->pluck('role')->all())->toBe(['admin', 'member'])
        ->and(DB::table('model_has_roles')->count())->toBe(0);
});
