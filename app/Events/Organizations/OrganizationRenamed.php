<?php

declare(strict_types=1);

namespace App\Events\Organizations;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A organization was renamed. Carries identifiers and plain values only, so queued
 * listeners re-load the records they need.
 */
class OrganizationRenamed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $organizationId,
        public readonly int $actorId,
        public readonly string $previousName,
        public readonly string $name,
    ) {}
}
