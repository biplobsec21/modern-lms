<?php

declare(strict_types=1);

/*
 * Horizon supervises the workers, but its dashboard is off (openspec:
 * background-jobs, design decision 2). Queue health is on the platform
 * console's queues page.
 */

use App\Models\User;
use App\Support\Tenancy\ReservedSlugs;

it('answers not found for the dashboard and its API to everyone', function (?Closure $makeUser) {
    $user = $makeUser?->__invoke();

    foreach (['/horizon', '/horizon/dashboard', '/horizon/api/stats', '/horizon/api/jobs/failed'] as $path) {
        ($user ? $this->actingAs($user) : $this)->get($path)->assertNotFound();
    }
})->with([
    'guest' => [null],
    'organization owner' => [fn () => User::factory()->inOrganization()->create()],
    'platform administrator' => [fn () => User::factory()->platformAdministrator()->create()],
]);

it('keeps the dashboard path out of organization addresses', function () {
    expect(app(ReservedSlugs::class)->contains('horizon'))->toBeTrue();
});

it('runs one supervisor per queue in every environment', function () {
    $queues = collect(config('horizon.defaults'))->map(fn (array $supervisor) => $supervisor['queue'])->all();

    expect($queues)->toBe([
        'assessments' => ['assessments'],
        'notifications' => ['notifications'],
        'default' => ['default'],
        'bulk' => ['bulk'],
    ]);

    foreach (config('horizon.defaults') as $name => $supervisor) {
        expect($supervisor['timeout'])->toBeLessThan(config('queue.connections.redis.retry_after'), "{$name} timeout must stay below retry_after");
    }
});
