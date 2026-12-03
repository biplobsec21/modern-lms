<?php

declare(strict_types=1);

namespace Tests\Support\Platform;

use App\Support\Platform\QueueFigures;
use App\Support\Platform\QueueStatus;

/** Fixed queue figures for the queues page tests. */
final class FakeQueueStatus implements QueueStatus
{
    /**
     * @param  list<QueueFigures>  $queues
     */
    public function __construct(
        public bool $running = true,
        public array $queues = [],
    ) {}

    public function workersRunning(): bool
    {
        return $this->running;
    }

    public function queues(): array
    {
        return $this->queues;
    }
}
