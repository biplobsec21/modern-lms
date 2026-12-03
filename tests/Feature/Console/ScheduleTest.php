<?php

declare(strict_types=1);

/*
 * Scheduled tasks run once and never overlap (OPS-06; openspec:
 * background-jobs, "Scheduled tasks run once and never overlap").
 */

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/** @return list<Event> */
function scheduledEvents(): array
{
    return app(Schedule::class)->events();
}

it('runs every scheduled task on one server without overlapping itself', function () {
    $unguarded = [];

    foreach (scheduledEvents() as $event) {
        $missing = array_keys(array_filter([
            'onOneServer' => ! $event->onOneServer,
            'withoutOverlapping' => ! $event->withoutOverlapping,
        ]));

        if ($missing !== []) {
            $unguarded[] = ($event->description ?? $event->getSummaryForDisplay()).': '.implode(', ', $missing);
        }
    }

    expect($unguarded)->toBe([], "Unguarded scheduled tasks:\n".implode("\n", $unguarded));
});

it('schedules queue metrics and failed-job pruning', function () {
    $commands = collect(scheduledEvents())->map(fn (Event $event) => (string) $event->command)->implode("\n");

    expect($commands)->toContain('horizon:snapshot')
        ->toContain('queue:prune-failed --hours=720')
        ->toContain('queue:prune-batches --hours=720');
});
