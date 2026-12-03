<?php

declare(strict_types=1);

namespace App\Support\Platform;

/** One queue's figures on the queues page. */
final readonly class QueueFigures
{
    /**
     * @param  int|null  $waitSeconds  null when no job on the queue has been timed yet
     */
    public function __construct(
        public string $name,
        public int $pending,
        public ?int $waitSeconds,
    ) {}
}
