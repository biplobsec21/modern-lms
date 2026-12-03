<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Platform\HorizonQueueStatus;
use App\Support\Platform\QueueStatus;
use App\Support\Queue\AddOrganizationToPayload;
use App\Support\Queue\AssertQueueIsSafe;
use App\Support\Queue\LogFailedJob;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

/**
 * Background jobs (OPS-06, OPS-07): the driver guard, the organization in
 * the payload envelope, the failed-job log entry and the queues page's
 * status reader.
 */
class QueueServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        QueueStatus::class => HorizonQueueStatus::class,
    ];

    public function boot(): void
    {
        $connection = config('queue.default');

        (new AssertQueueIsSafe)(
            $this->app->environment(),
            $connection,
            is_string($connection) ? config("queue.connections.{$connection}.driver") : null,
        );

        Queue::createPayloadUsing(new AddOrganizationToPayload);
        Queue::failing(new LogFailedJob);
    }
}
