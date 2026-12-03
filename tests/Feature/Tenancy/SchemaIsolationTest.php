<?php

declare(strict_types=1);

/*
 * Schema rules (TEN-01, TEN-06, TEN-10): every table is either owned by an
 * organization or explicitly global, tenant tables carry the composite key
 * that composite foreign keys point at, and every tenant model uses the
 * BelongsToOrganization trait.
 */

use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

pest()->group('isolation');

/**
 * @return array<string, list<string>> table => column names
 */
function databaseTables(): array
{
    $database = Schema::getConnection()->getDatabaseName();
    $tables = [];

    foreach (Schema::getTables() as $table) {
        if (($table['schema'] ?? $database) === $database) {
            $tables[$table['name']] = Schema::getColumnListing($table['name']);
        }
    }

    return $tables;
}

/**
 * @param  array<string, list<string>>  $tables
 * @return list<string>
 */
function tablesWithoutOrganization(array $tables): array
{
    /** @var list<string> $global */
    $global = config('tenancy.global_tables');

    return array_values(array_filter(
        array_keys($tables),
        fn (string $table) => ! in_array('organization_id', $tables[$table], true) && ! in_array($table, $global, true),
    ));
}

/**
 * @return list<string>
 */
function tenantTables(): array
{
    return array_keys(array_filter(databaseTables(), fn (array $columns) => in_array('organization_id', $columns, true)));
}

/**
 * @return list<class-string<Model>>
 */
function applicationModels(): array
{
    $models = [];

    foreach (glob(app_path('Models/*.php')) ?: [] as $file) {
        $class = 'App\\Models\\'.basename($file, '.php');

        if (is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
            $models[] = $class;
        }
    }

    return $models;
}

it('has an organization column on every table that is not listed as global', function () {
    expect(tablesWithoutOrganization(databaseTables()))->toBe([]);
});

it('names a new table that has neither an organization column nor a global listing', function () {
    $tables = [...databaseTables(), 'course_notes' => ['id', 'body', 'created_at']];

    expect(tablesWithoutOrganization($tables))->toBe(['course_notes']);
});

it('lists only tables that exist as global', function () {
    expect(array_diff(config('tenancy.global_tables'), array_keys(databaseTables())))->toBe([]);
});

it('lists only package tables that exist and carry an organization column', function () {
    foreach (config('tenancy.package_tables') as $table) {
        expect(tenantTables())->toContain($table);
    }
});

it('gives every tenant table with an id a unique (organization_id, id) key', function () {
    expect(tenantTables())->toContain('organization_memberships', 'invitations', 'branches', 'roles');

    foreach (tenantTables() as $table) {
        if (in_array($table, config('tenancy.package_tables'), true) && ! in_array('id', databaseTables()[$table], true)) {
            continue;
        }

        $hasKey = collect(Schema::getIndexes($table))
            ->contains(fn (array $index) => $index['unique'] && $index['columns'] === ['organization_id', 'id']);

        expect($hasKey)->toBeTrue("Table [{$table}] has no unique (organization_id, id) key.");
    }
});

it('uses BelongsToOrganization in exactly the models whose table belongs to an organization', function () {
    $tenantTables = tenantTables();

    foreach (applicationModels() as $class) {
        $model = new $class;

        if (in_array($model->getTable(), config('tenancy.package_tables'), true)) {
            continue;
        }

        $isTenant = in_array($model->getTable(), $tenantTables, true);
        $usesTrait = in_array(BelongsToOrganization::class, class_uses_recursive($class), true);

        expect($usesTrait)->toBe($isTenant, $isTenant
            ? "{$class} stores organization data in [{$model->getTable()}] but does not use BelongsToOrganization."
            : "{$class} uses BelongsToOrganization but [{$model->getTable()}] has no organization_id.");
    }
});
