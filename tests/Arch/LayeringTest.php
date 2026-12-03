<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Architecture rules (requirements spec, section 9)
|--------------------------------------------------------------------------
|
| Request flow: Controller -> Form Request -> Policy -> Action -> Domain -> Models.
| These tests keep HTTP and presentation concerns out of the business layers.
|
| Rules that target namespaces which do not exist yet pass on an empty set and
| start to bite as soon as the first class is added there.
|
| Starter-kit exceptions are listed explicitly so they stay visible. Remove an
| entry from an ignore list once the kit code has been refactored.
|
*/

// --- Debugging and configuration hygiene -----------------------------------

arch('no debugging helpers are left in application code')
    ->expect(['dd', 'ddd', 'dump', 'ray', 'var_dump', 'print_r', 'die', 'exit'])
    ->not->toBeUsed();

arch('env() is only read inside config files')
    ->expect('env')
    ->not->toBeUsedIn('App');

// --- Strict types in the new layers ----------------------------------------

arch('domain code declares strict types')
    ->expect('App\Domain')
    ->toUseStrictTypes();

arch('support code declares strict types')
    ->expect('App\Support')
    ->toUseStrictTypes();

arch('actions declare strict types')
    ->expect('App\Actions')
    ->toUseStrictTypes();

// --- Domain layer (spec 9.4) -----------------------------------------------

arch('domain does not depend on HTTP, Inertia or the HTTP layer')
    ->expect('App\Domain')
    ->not->toUse([
        'Illuminate\Http',
        'Inertia',
        'App\Http',
    ]);

arch('domain does not use request, session or response helpers')
    ->expect(['request', 'session', 'redirect', 'response', 'back', 'view', 'inertia'])
    ->not->toBeUsedIn('App\Domain');

// --- Application actions (spec 9.3) ----------------------------------------

arch('actions are testable without an HTTP request')
    ->expect('App\Actions')
    ->not->toUse([
        'Inertia',
        'Illuminate\Http\Request',
        'Illuminate\Foundation\Http\FormRequest',
        'App\Http',
    ]);

arch('actions do not use request or response helpers')
    ->expect(['request', 'redirect', 'response', 'back', 'view', 'inertia'])
    ->not->toBeUsedIn('App\Actions');

// --- Support layer ---------------------------------------------------------

arch('support code does not depend on the HTTP layer or Inertia')
    ->expect('App\Support')
    ->not->toUse([
        'Inertia',
        'App\Http',
    ]);

// --- Controllers (spec 9.2) ------------------------------------------------

arch('controllers have the Controller suffix')
    ->expect('App\Http\Controllers')
    ->toHaveSuffix('Controller');

arch('controllers do not talk to the database facade directly')
    ->expect('App\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('controllers are only referenced from the HTTP layer')
    ->expect('App\Http\Controllers')
    ->toOnlyBeUsedIn('App\Http');

// --- Models and persistence (spec 9.5) -------------------------------------

arch('models do not depend on the HTTP layer or Inertia')
    ->expect('App\Models')
    ->not->toUse([
        'App\Http',
        'Inertia',
        'Illuminate\Http',
    ]);

// --- Other layers ----------------------------------------------------------

arch('authorization policies do not depend on the HTTP layer or Inertia')
    ->expect('App\Policies')
    ->not->toUse([
        'App\Http',
        'Inertia',
        'Illuminate\Http',
    ]);

arch('enums are enums')
    ->expect('App\Enums')
    ->toBeEnums();

arch('form requests extend FormRequest')
    ->expect('App\Http\Requests')
    ->toExtend('Illuminate\Foundation\Http\FormRequest');

// --- Access control (ROL-08) -------------------------------------------------

/*
 * The permission package keeps the roles relation on the user model for
 * whichever organization was current when it was read. Its checks and
 * writes are therefore called only by App\Support\Access (which selects the
 * organization first) and by Actions; everything else asks Access.
 */
test('only the access support classes and Actions call the permission package', function () {
    $base = realpath(__DIR__.'/../..');
    $found = [];

    foreach (['app', 'database', 'routes'] as $directory) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$base}/{$directory}", FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $relative = str_replace("{$base}/", '', (string) realpath($file->getPathname()));

            if ($file->getExtension() !== 'php' || str_starts_with($relative, 'app/Support/Access/') || str_starts_with($relative, 'app/Actions/')) {
                continue;
            }

            foreach (file($file->getPathname()) ?: [] as $number => $line) {
                if (preg_match('/->(hasPermissionTo|checkPermissionTo|hasRole|hasAnyRole|hasAllRoles|assignRole|removeRole|syncRoles|givePermissionTo|revokePermissionTo|syncPermissions|getAllPermissions)\(/', $line) === 1) {
                    $found[] = "{$relative}:".($number + 1);
                }
            }
        }
    }

    expect($found)->toBe([]);
});
