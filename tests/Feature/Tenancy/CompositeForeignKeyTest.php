<?php

declare(strict_types=1);

/*
 * foreignForOrganization(): the database itself refuses a reference into
 * another organization (TEN-06).
 *
 * MariaDB and MySQL commit the open transaction on any DDL, which would end
 * the per-test transaction of RefreshDatabase. The probe therefore works on a
 * second connection to the same database and removes everything it made.
 */

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

pest()->group('isolation');

it('rejects a child row that points at another organization\'s parent', function () {
    config(['database.connections.tenancy_probe' => config('database.connections.'.config('database.default'))]);

    /** @var Connection $db */
    $db = DB::connection('tenancy_probe');
    $schema = $db->getSchemaBuilder();
    $table = 'tenancy_probe_children';

    $organization = fn (string $slug): int => $db->table('organizations')->insertGetId([
        'public_id' => (string) Str::ulid(), 'name' => $slug, 'slug' => $slug, 'status' => 'active',
        'timezone' => 'Asia/Dhaka', 'locale' => 'en', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $branch = fn (int $organizationId, string $code): int => $db->table('branches')->insertGetId([
        'organization_id' => $organizationId, 'public_id' => (string) Str::ulid(), 'name' => $code,
        'code' => $code, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
    ]);

    $organizations = [];

    try {
        $schema->create($table, function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('branch_id', 'branches');
        });

        $organizations = [$organization('probe-org-a'), $organization('probe-org-b')];
        $branchA = $branch($organizations[0], 'PRA');
        $branchB = $branch($organizations[1], 'PRB');

        $db->table($table)->insert(['organization_id' => $organizations[0], 'branch_id' => $branchA]);

        expect(fn () => $db->table($table)->insert(['organization_id' => $organizations[0], 'branch_id' => $branchB]))
            ->toThrow(QueryException::class);

        expect($db->table($table)->count())->toBe(1);
    } finally {
        $schema->dropIfExists($table);
        $db->table('branches')->whereIn('organization_id', $organizations)->delete();
        $db->table('organizations')->whereIn('id', $organizations)->delete();
        $db->disconnect();
    }
});
