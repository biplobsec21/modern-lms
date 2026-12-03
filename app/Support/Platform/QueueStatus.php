<?php

declare(strict_types=1);

namespace App\Support\Platform;

/**
 * Queue health for the platform console's queues page (OPS-06; openspec:
 * background-jobs, design decision 9). Tests bind a fake.
 */
interface QueueStatus
{
    /** Whether any Horizon master supervisor is running. */
    public function workersRunning(): bool;

    /**
     * One row per queue, in priority order.
     *
     * @return list<QueueFigures>
     */
    public function queues(): array;
}
