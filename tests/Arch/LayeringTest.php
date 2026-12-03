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

/**
 * Starter-kit controllers that still call DB::transaction() directly.
 * New controllers must delegate multi-record writes to an Action (spec 9.2).
 */
const KIT_CONTROLLERS_USING_DB = [
    'App\Http\Controllers\Teams\TeamController',
    'App\Http\Controllers\Teams\TeamInvitationController',
];

/**
 * Starter-kit actions written before the strict-types rule existed.
 */
const KIT_ACTIONS_WITHOUT_STRICT_TYPES = [
    'App\Actions\Fortify',
    'App\Actions\Teams\CreateTeam',
];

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
    ->toUseStrictTypes()
    ->ignoring(KIT_ACTIONS_WITHOUT_STRICT_TYPES);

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
    ->not->toUse('Illuminate\Support\Facades\DB')
    ->ignoring(KIT_CONTROLLERS_USING_DB);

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
