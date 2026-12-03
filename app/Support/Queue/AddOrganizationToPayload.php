<?php

declare(strict_types=1);

namespace App\Support\Queue;

use App\Support\Tenancy\Jobs\OrganizationScopedJob;

/**
 * Payload hook (TEN-07; openspec: background-jobs, design decision 6): puts
 * the organization of an organization-scoped job in the payload envelope,
 * outside the command, so the failure log and the queues page can name it
 * even when the command is encrypted. Other jobs get nothing.
 */
final class AddOrganizationToPayload
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, int>
     */
    public function __invoke(?string $connection, ?string $queue, array $payload): array
    {
        $command = $payload['data']['command'] ?? null;

        if (! $command instanceof OrganizationScopedJob || $command->organizationId() === null) {
            return [];
        }

        return ['organization_id' => $command->organizationId()];
    }
}
