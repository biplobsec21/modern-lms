<?php

declare(strict_types=1);

namespace App\Support\Tenancy\Jobs;

/**
 * Marker for a queued job that touches no organization-owned data, such as
 * sending a passcode to a person. Every job declares one of the two
 * contracts; the architecture tests enforce it.
 */
interface RunsWithoutOrganization {}
