<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/*
 * Platform authority is a nullable column on users (ROL-12), added and
 * removed cleanly.
 */

beforeEach(fn () => $this->artisan('migrate:fresh'));

it('adds and removes the platform role column', function () {
    expect(Schema::hasColumn('users', 'platform_role'))->toBeTrue();

    Artisan::call('migrate:rollback', ['--path' => 'database/migrations/2026_12_06_000100_add_platform_role_to_users.php']);

    expect(Schema::hasColumn('users', 'platform_role'))->toBeFalse();

    Artisan::call('migrate', ['--path' => 'database/migrations/2026_12_06_000100_add_platform_role_to_users.php']);

    expect(Schema::hasColumn('users', 'platform_role'))->toBeTrue();
});
