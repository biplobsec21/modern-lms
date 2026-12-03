<?php

declare(strict_types=1);

namespace App\Support\Queue;

use RuntimeException;

/**
 * Boot guard: outside local development and tests, background work runs on
 * Redis (or another real queue) under a supervisor (OPS-06). The database
 * and in-process drivers would silently run jobs on the web server or lose
 * them, so the application refuses to start instead.
 */
final readonly class AssertQueueIsSafe
{
    /** Environments that may use any driver. */
    private const array RELAXED_ENVIRONMENTS = ['local', 'testing'];

    /** Drivers acceptable outside those environments. */
    private const array REAL_QUEUE_DRIVERS = ['redis', 'sqs'];

    public function __invoke(string $environment, mixed $connection, mixed $driver): void
    {
        if (in_array($environment, self::RELAXED_ENVIRONMENTS, true)
            || in_array($driver, self::REAL_QUEUE_DRIVERS, true)) {
            return;
        }

        throw new RuntimeException(sprintf(
            'Background jobs must run on Redis in %s. Set QUEUE_CONNECTION=redis (it is [%s], driver [%s]).',
            $environment,
            is_string($connection) ? $connection : get_debug_type($connection),
            is_string($driver) ? $driver : get_debug_type($driver),
        ));
    }
}
