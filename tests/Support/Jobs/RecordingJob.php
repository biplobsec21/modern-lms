<?php

declare(strict_types=1);

namespace Tests\Support\Jobs;

use App\Support\Queue\QueueName;
use App\Support\Tenancy\Jobs\RunsWithoutOrganization;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;

/**
 * Records that it ran; used to check when queued work actually runs.
 */
#[Queue(QueueName::Default)]
#[Tries(1)]
#[Backoff(0)]
#[Timeout(10)]
final class RecordingJob implements RunsWithoutOrganization, ShouldQueue
{
    use Dispatchable, Queueable;

    /** @var list<string> */
    public static array $runs = [];

    public function __construct(public string $label) {}

    public function handle(): void
    {
        self::$runs[] = $this->label;
    }
}
