<?php

declare(strict_types=1);

namespace App\Support\Platform;

use App\Support\Queue\QueueName;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Laravel\Horizon\Contracts\MetricsRepository;
use Laravel\Horizon\Contracts\SupervisorRepository;
use Laravel\Horizon\WaitTimeCalculator;

/**
 * Reads queue health from Redis and Horizon: pending jobs from the queue,
 * the estimated wait from Horizon's timings (recorded by `horizon:snapshot`)
 * and whether a master supervisor is alive.
 */
final readonly class HorizonQueueStatus implements QueueStatus
{
    private const string CONNECTION = 'redis';

    public function __construct(
        private QueueFactory $queue,
        private MasterSupervisorRepository $masters,
        private SupervisorRepository $supervisors,
        private MetricsRepository $metrics,
        private WaitTimeCalculator $waits,
    ) {}

    public function workersRunning(): bool
    {
        return $this->masters->all() !== [];
    }

    public function queues(): array
    {
        $supervisors = $this->supervisors->all();

        return array_map(function (QueueName $queue) use ($supervisors): QueueFigures {
            $pending = (int) $this->queue->connection(self::CONNECTION)->size($queue->value);

            return new QueueFigures($queue->value, $pending, $this->waitFor($queue->value, $pending, $supervisors));
        }, QueueName::cases());
    }

    /**
     * @param  array<int, object>  $supervisors
     */
    private function waitFor(string $queue, int $pending, array $supervisors): ?int
    {
        if ($pending === 0) {
            return 0;
        }

        if ((float) $this->metrics->runtimeForQueue($queue) <= 0.0) {
            return null;
        }

        $processes = array_sum(array_map(
            fn (object $supervisor): int => (int) ($supervisor->processes[self::CONNECTION.':'.$queue] ?? 0),
            $supervisors,
        ));

        return (int) $this->waits->calculateTimeToClear(self::CONNECTION, $queue, $processes);
    }
}
