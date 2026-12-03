<?php

declare(strict_types=1);

namespace App\Events\Teams;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A team was renamed. Carries identifiers and plain values only, so queued
 * listeners re-load the records they need.
 */
class TeamRenamed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $teamId,
        public readonly int $actorId,
        public readonly string $previousName,
        public readonly string $name,
        public readonly string $previousSlug,
        public readonly string $slug,
    ) {}
}
