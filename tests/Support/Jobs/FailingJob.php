<?php

declare(strict_types=1);

namespace Tests\Support\Jobs;

use App\Support\Queue\QueueName;
use App\Support\Tenancy\Jobs\RunsWithoutOrganization;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use RuntimeException;

/** A job that always throws, with a message that must stay out of the log. */
#[Queue(QueueName::Default)]
#[Tries(2)]
#[Backoff(0)]
#[Timeout(10)]
final class FailingJob implements RunsWithoutOrganization, ShouldQueue
{
    use Queueable;

    public function __construct(public string $secret) {}

    public function handle(): void
    {
        throw new RuntimeException("Could not finish for {$this->secret}");
    }
}
