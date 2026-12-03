<?php

declare(strict_types=1);

/*
 * Source scan (TEN-05): validation rules and query-builder access to tenant
 * tables go through OrganizationRules or the scoped models, never through a
 * plain Rule::exists / Rule::unique, an "exists:" / "unique:" string rule or
 * DB::table() / $connection->table(). Tenant tables are read from the schema, so a new tenant table
 * is covered without changing this test.
 *
 * Text-based: a dynamic table name escapes it. The route sweep's 422 and 404
 * cases cover the forms that exist.
 */

use Illuminate\Support\Facades\Schema;

pest()->group('isolation');

/** Files allowed to build rules for tenant tables. */
const TENANT_RULE_FILES_ALLOWED = [
    'app/Support/Tenancy/OrganizationRules.php',
];

/** Files allowed raw queries on tenant tables, with the reason. */
const TENANT_RAW_QUERY_FILES_ALLOWED = [
    // The audit retention run deletes old entries of every organization on the
    // maintenance connection (AUD-05); the triggers refuse anyone else.
    'app/Support/Audit/AuditRetention.php',
    // Role assignments live in the permission package's pivot table, which has
    // no model; every query names the organization explicitly (ROL-04, ROL-08).
    'app/Support/Access/MemberRoles.php',
    // The platform console's organization list counts active owners and
    // members per organization row; each count is tied to its own row and
    // returns no data from inside the organization (ROL-12).
    'app/Support/Platform/OrganizationDirectory.php',
];

/**
 * @return list<string> "file:line: text" for each use of a tenant table
 */
function tenantTableAccess(string $directory, array $tenantTables): array
{
    $tables = implode('|', array_map(fn (string $table) => preg_quote($table, '/'), $tenantTables));
    $patterns = [
        "/Rule::(exists|unique)\\(\\s*['\"]({$tables})['\"]/",
        "/['\"|](exists|unique):({$tables})\\b/",
        "/(DB::|->)table\\(\\s*['\"]({$tables})['\"]/",
    ];

    $found = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $relative = ltrim(str_replace(base_path(), '', $file->getPathname()), '/');

        if (in_array($relative, [...TENANT_RULE_FILES_ALLOWED, ...TENANT_RAW_QUERY_FILES_ALLOWED], true)) {
            continue;
        }

        foreach (file($file->getPathname()) ?: [] as $number => $line) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $line) === 1) {
                    $found[] = $relative.':'.($number + 1).': '.trim($line);
                }
            }
        }
    }

    return $found;
}

/**
 * @return list<string>
 */
function scannedTenantTables(): array
{
    $tables = [];

    foreach (Schema::getTables() as $table) {
        if (Schema::hasColumn($table['name'], 'organization_id')) {
            $tables[] = $table['name'];
        }
    }

    return $tables;
}

it('builds no validation rule or raw query on a tenant table outside OrganizationRules', function () {
    expect(tenantTableAccess(app_path(), scannedTenantTables()))->toBe([]);
});

it('finds each forbidden form when it appears', function () {
    $directory = storage_path('framework/testing/tenancy-scan');
    @mkdir($directory, 0777, true);
    file_put_contents("{$directory}/Probe.php", implode("\n", [
        '<?php',
        "Rule::exists('branches', 'public_id');",
        "\$rules = ['branch' => 'required|exists:branches,public_id'];",
        "DB::table('invitations')->count();",
        "DB::connection('other')->table('branches')->delete();",
        "Rule::unique('users', 'email');",
    ]));

    try {
        $found = tenantTableAccess($directory, ['branches', 'invitations']);
    } finally {
        @unlink("{$directory}/Probe.php");
        @rmdir($directory);
    }

    expect($found)->toHaveCount(4)
        ->and(implode("\n", $found))->toContain("Rule::exists('branches'")->toContain('exists:branches')->toContain("DB::table('invitations')")->toContain("->table('branches')")
        ->not->toContain("Rule::unique('users'");
});
