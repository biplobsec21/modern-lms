<?php

declare(strict_types=1);

/*
 * Outside local development and tests, the queue must be a real one (OPS-06;
 * openspec: background-jobs, "Queues outside tests run on Redis").
 */

use App\Support\Queue\AssertQueueIsSafe;
use Illuminate\Support\Facades\Process;

it('refuses to start production or staging on the database or in-process queue', function (string $environment, string $connection, string $driver) {
    expect(fn () => (new AssertQueueIsSafe)($environment, $connection, $driver))
        ->toThrow(RuntimeException::class, 'Set QUEUE_CONNECTION=redis');
})->with([
    'production, database' => ['production', 'database', 'database'],
    'production, sync' => ['production', 'sync', 'sync'],
    'staging, database' => ['staging', 'database', 'database'],
    'staging, deferred' => ['staging', 'deferred', 'deferred'],
]);

it('starts production on Redis and local development and tests on anything', function (string $environment, string $connection, string $driver) {
    (new AssertQueueIsSafe)($environment, $connection, $driver);

    expect(true)->toBeTrue();
})->with([
    'production, redis' => ['production', 'redis', 'redis'],
    'staging, redis' => ['staging', 'redis', 'redis'],
    'local, database' => ['local', 'database', 'database'],
    'testing, sync' => ['testing', 'sync', 'sync'],
]);

it('names the setting when a real production process starts on the database queue', function () {
    $run = fn (string $queue) => Process::path(base_path())
        ->env(['APP_ENV' => 'production', 'FILE_SCANNER' => 'clamav', 'QUEUE_CONNECTION' => $queue, 'DEMO_MODE' => '', 'DEMO_USER_PASSWORD' => '', 'DEMO_OTP' => ''])
        ->run([PHP_BINARY, 'artisan', 'env']);

    $unsafe = $run('database');

    expect($unsafe->successful())->toBeFalse()
        ->and($unsafe->output().$unsafe->errorOutput())->toContain('QUEUE_CONNECTION=redis');

    expect($run('redis')->successful())->toBeTrue();
});
