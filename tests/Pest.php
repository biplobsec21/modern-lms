<?php

use App\Actions\Organizations\OrganizationProfileData;
use App\Actions\Organizations\UpdateOrganizationProfile;
use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\AuditEntry;
use App\Models\Organization;
use App\Models\PlatformAuditEntry;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\MemberRoles;
use App\Support\Access\RoleDefinitions;
use App\Support\Audit\AuditChanges;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Migration tests change the schema, which commits on MariaDB: no wrapping transaction.
pest()->extend(TestCase::class)->in('Migrations');

// After every audit test, no entry it wrote may hold a secret (AUD-02).
pest()->afterEach(fn () => assertNoSecretsInAuditEntries())->in('Feature/Audit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Run assertions or setup on organization-owned data inside one
 * organization, the way a request would. Organization-owned models refuse to
 * be read or written with no organization selected (TEN-04).
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function withinOrganization(Organization $organization, Closure $callback): mixed
{
    return app(CurrentOrganization::class)->runAs($organization, $callback);
}

/**
 * Give a member a role in the organization, as GrantRole would without its
 * checks or audit entry (test setup only).
 */
function grantRole(User $user, Organization $organization, SystemRole|Role $role): Role
{
    $roles = app(MemberRoles::class);
    $role = $role instanceof SystemRole ? $roles->template($role) : $role;

    $roles->grant($organization, $user, $role);

    return $role;
}

/**
 * The shared template of a system role.
 */
function roleTemplate(SystemRole $role): Role
{
    return app(MemberRoles::class)->template($role);
}

/**
 * Names of the roles the user holds in the organization, in role order.
 *
 * @return list<string>
 */
function heldRoleNames(User $user, Organization $organization): array
{
    return array_map(fn (Role $role) => $role->name, app(MemberRoles::class)->ofUser($organization, $user));
}

/**
 * Revoke every role the member holds in the organization (test setup only).
 */
function revokeRoles(User $user, Organization $organization): void
{
    app(MemberRoles::class)->revokeAll($organization, $user);
}

/**
 * A custom role of the organization with the given permissions (test setup only).
 *
 * @param  list<Permission>  $permissions
 */
function customRole(Organization $organization, string $name, array $permissions): Role
{
    return app(RoleDefinitions::class)->create($organization, $name, $permissions);
}

/**
 * Audit entries of one organization, oldest first (AUD-01).
 *
 * @return Collection<int, AuditEntry>
 */
function auditEntries(Organization $organization, ?AuditAction $action = null): Collection
{
    return withinOrganization($organization, fn () => AuditEntry::query()
        ->when($action, fn ($query) => $query->where('action', $action->value))
        ->orderBy('sequence')
        ->get());
}

/**
 * Platform audit entries, oldest first (AUD-01).
 *
 * @return Collection<int, PlatformAuditEntry>
 */
function platformAuditEntries(?AuditAction $action = null): Collection
{
    return PlatformAuditEntry::query()
        ->when($action, fn ($query) => $query->where('action', $action->value))
        ->orderBy('sequence')
        ->get();
}

/**
 * Capture the security log channel (SEC-12) in memory.
 */
function fakeSecurityLog(): TestHandler
{
    $handler = new TestHandler;

    config(['logging.channels.security' => [
        'driver' => 'custom',
        'via' => fn () => new Logger('security', [$handler]),
    ]]);
    Log::forgetChannel('security');

    return $handler;
}

/**
 * Fail when any audit entry holds a sensitive key with a value other than
 * "changed" (AUD-02). Runs after each test in tests/Feature/Audit.
 */
function assertNoSecretsInAuditEntries(): void
{
    if (! app()->bound('db')) {
        return;
    }

    $found = [];

    $walk = function (mixed $values, string $path) use (&$walk, &$found): void {
        if (! is_array($values)) {
            return;
        }

        foreach ($values as $key => $value) {
            $here = "{$path}.{$key}";

            if (is_string($key) && AuditChanges::isSensitive($key)) {
                $redacted = $value === AuditChanges::REDACTED
                    || $value === ['from' => AuditChanges::REDACTED, 'to' => AuditChanges::REDACTED];

                if (! $redacted) {
                    $found[] = $here;
                }

                continue;
            }

            $walk($value, $here);
        }
    };

    foreach (['audit_logs', 'platform_audit_logs'] as $table) {
        foreach (DB::table($table)->get(['public_id', 'changes', 'metadata']) as $row) {
            $walk(json_decode((string) $row->changes, true), "{$table}:{$row->public_id}.changes");
            $walk(json_decode((string) $row->metadata, true), "{$table}:{$row->public_id}.metadata");
        }
    }

    expect($found)->toBe([], 'Audit entries hold secrets: '.implode(', ', $found));
}

/**
 * The organization's current profile as settings form input, with overrides
 * (ORG-02).
 *
 * @param  array<string, string|null>  $overrides
 * @return array<string, string|null>
 */
function profileForm(Organization $organization, array $overrides = []): array
{
    return [
        'name' => $organization->name,
        'contact_email' => $organization->contact_email,
        'contact_phone' => $organization->contact_phone,
        'contact_address' => $organization->contact_address,
        'timezone' => $organization->timezone,
        'locale' => $organization->locale,
        ...$overrides,
    ];
}

/**
 * The organization's current profile as action input, with overrides in
 * form-field names.
 *
 * @param  array<string, string|null>  $overrides
 */
function profileData(Organization $organization, array $overrides = []): OrganizationProfileData
{
    $form = profileForm($organization, $overrides);

    return new OrganizationProfileData(
        name: (string) $form['name'],
        contactEmail: $form['contact_email'],
        contactPhone: $form['contact_phone'],
        contactAddress: $form['contact_address'],
        timezone: (string) $form['timezone'],
        locale: (string) $form['locale'],
    );
}

/**
 * Rename through the profile action, keeping the other fields.
 */
function renameOrganization(User $actor, Organization $organization, string $name): Organization
{
    return app(UpdateOrganizationProfile::class)->handle($actor, $organization, profileData($organization, ['name' => $name]));
}

/**
 * Store a failed job the way the queue worker does (OPS-07) and return its
 * uuid. The envelope is merged over a plain one for a job on `default`.
 *
 * @param  array<string, mixed>  $envelope
 */
function insertFailedJob(
    array $envelope = [],
    string $exception = "RuntimeException: Something went wrong in /app/Jobs/Example.php:10\nStack trace:\n#0 {main}",
    ?DateTimeInterface $failedAt = null,
    string $queue = 'default',
    string $connection = 'database',
): string {
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => $connection,
        'queue' => $queue,
        'payload' => json_encode(array_merge([
            'uuid' => $uuid,
            'displayName' => 'App\\Jobs\\Files\\CheckStoredFile',
            'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
            'maxTries' => 8,
            'data' => ['commandName' => 'App\\Jobs\\Files\\CheckStoredFile', 'command' => 'O:8:"stdClass":0:{}'],
        ], $envelope)),
        'exception' => $exception,
        'failed_at' => $failedAt ?? now(),
    ]);

    return $uuid;
}
