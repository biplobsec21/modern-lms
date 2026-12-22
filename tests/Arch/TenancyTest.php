<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Tenancy architecture rules (TEN-05, TEN-07)
|--------------------------------------------------------------------------
|
| Every way around the organization scope is listed here, so each one is
| visible in review. Adding a class to an allow-list needs a reason in the
| pull request.
|
*/

use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\Jobs\OrganizationScopedJob;
use App\Support\Tenancy\Jobs\RunsWithoutOrganization;
use App\Support\Tenancy\Tenancy;

pest()->group('isolation');

/*
 * The Arch suite runs without booting Laravel, so paths are built by hand
 * instead of with app_path() and friends.
 */
const TENANCY_BASE_PATH = __DIR__.'/../..';

/**
 * The only classes that may lift the organization scope.
 */
const TENANCY_BYPASS_ALLOWED = [
    // Lists a person's memberships for the switcher and the landing choice.
    'App\Support\Tenancy\UserOrganizations',
    // Finds an invitation by code or invited email before an organization is chosen; daily cleanup.
    'App\Support\Tenancy\InvitationCodes',
    // Daily cleanup of stored files; each file is then handled inside its own organization.
    'App\Support\Tenancy\FileRetention',
    // The platform console's organization list: counts only, no data inside an organization (ROL-12).
    'App\Support\Platform\OrganizationDirectory',
    // Says whether an account is one organization's alone before an administrator recovers it (ACC-03).
    'App\Support\Tenancy\AccountOwnership',
    // A platform staff member's own support grants, across organizations (PRV-16).
    'App\Support\Platform\StaffSupportGrants',
    // Seeds demo organizations from the console.
    'Database\Seeders\DemoUserSeeder',
    // Test factories write rows for whichever organization a test names.
    'Database\Factories\Concerns',
];

/**
 * Outside Support, Http, Jobs and the service provider, code receives its
 * organization as an argument instead of reading the current one. These
 * model methods select an organization for a single write they own.
 */
const CURRENT_ORGANIZATION_USERS_ALLOWED = [
    'App\Support',
    'App\Http',
    'App\Jobs',
    'App\Providers\TenancyServiceProvider',
    // Organization::addMember() writes the membership inside that organization.
    'App\Models\Organization',
    // HasOrganizations::activeMembershipIn() reads one membership inside that organization;
    // logoUrlOf() reads that organization's logo inside it, for the switcher.
    'App\Concerns\HasOrganizations',
    // Role::resolveRouteBindingQuery() binds only templates and the current
    // organization's custom roles. Roles cannot use the organization scope,
    // which would hide the shared templates.
    'App\Models\Role',
];

arch('only allow-listed classes use the cross-organization path')
    ->expect(Tenancy::class)
    ->toOnlyBeUsedIn(TENANCY_BYPASS_ALLOWED);

arch('the current organization is read only where a request or job selects it')
    ->expect(CurrentOrganization::class)
    ->toOnlyBeUsedIn(CURRENT_ORGANIZATION_USERS_ALLOWED);

test('no code removes global scopes by hand', function () {
    $found = [];

    foreach ([TENANCY_BASE_PATH.'/app', TENANCY_BASE_PATH.'/database'] as $directory) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            foreach (file($file->getPathname()) ?: [] as $number => $line) {
                if (preg_match('/withoutGlobalScopes?\(|->enterCrossOrganization\(/', $line) === 1
                    && ! str_ends_with($file->getPathname(), 'app/Support/Tenancy/Tenancy.php')) {
                    $found[] = str_replace(TENANCY_BASE_PATH.'/', '', $file->getPathname()).':'.($number + 1);
                }
            }
        }
    }

    expect($found)->toBe([]);
});

test('every job declares whether it runs in an organization, exactly once', function () {
    $jobs = [];

    $jobsPath = TENANCY_BASE_PATH.'/app/Jobs';
    $files = is_dir($jobsPath)
        ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($jobsPath, FilesystemIterator::SKIP_DOTS))
        : [];

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $class = 'App\\Jobs\\'.str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen($jobsPath) + 1));

        if (! class_exists($class) || (new ReflectionClass($class))->isAbstract()) {
            continue;
        }

        $jobs[] = $class;
        $contracts = (int) is_subclass_of($class, OrganizationScopedJob::class)
            + (int) is_subclass_of($class, RunsWithoutOrganization::class);

        expect($contracts)->toBe(1, "{$class} must implement exactly one of OrganizationScopedJob or RunsWithoutOrganization.");
    }

    expect($jobs)->not->toBeEmpty();
});
