<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Enums\AuditAction;
use App\Models\AuditEntry;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\OrganizationMismatch;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reads an organization's audit history for its page and its export (AUD-04).
 *
 * Rows name people and records by public identifier and name, never by
 * numeric id, and show times in the organization's time zone.
 */
final class AuditHistory
{
    public function __construct(private readonly CurrentOrganization $current) {}

    /**
     * Entries matching the filters, newest first.
     *
     * @return Builder<AuditEntry>
     */
    public function query(Organization $organization, AuditFilters $filters): Builder
    {
        // The organization scope already applies; refusing a mismatch keeps a
        // wrong selection from ever showing another organization's history.
        if ($this->current->id() !== $organization->id) {
            throw OrganizationMismatch::onWrite();
        }

        return AuditEntry::query()
            ->where('organization_id', $organization->id)
            ->when($filters->from, fn (Builder $query, $from) => $query->where('occurred_at', '>=', $from))
            ->when($filters->until, fn (Builder $query, $until) => $query->where('occurred_at', '<', $until))
            ->when($filters->actor, fn (Builder $query, string $actor) => $query->where('actor_public_id', $actor))
            ->when($filters->action, fn (Builder $query, AuditAction $action) => $query->where('action', $action->value))
            ->when($filters->group, fn (Builder $query, $group) => $query->whereIn(
                'action',
                array_map(fn (AuditAction $action) => $action->value, $group->actions()),
            ))
            ->when($filters->subject, fn (Builder $query, string $subject) => $query->where('subject_public_id', $subject))
            ->orderByDesc('sequence');
    }

    /**
     * People who appear as actors in the history, for the actor filter.
     *
     * @return list<array{id: string, name: string}>
     */
    public function actors(Organization $organization): array
    {
        $actors = $this->query($organization, new AuditFilters)
            ->reorder()
            ->whereNotNull('actor_public_id')
            ->select(['actor_public_id', 'actor_name'])
            ->distinct()
            ->orderBy('actor_name')
            ->limit(500)
            ->get()
            ->unique('actor_public_id')
            ->map(fn (AuditEntry $entry) => ['id' => (string) $entry->actor_public_id, 'name' => (string) $entry->actor_name])
            ->values()
            ->all();

        return array_values($actors);
    }

    /**
     * The support grants the entries were written under (AUD-08), keyed by
     * id, read in one query.
     *
     * @param  array<int, AuditEntry>  $entries
     * @return array<int, SupportGrant>
     */
    public function supportGrantsOf(Organization $organization, array $entries): array
    {
        $ids = array_values(array_unique(array_filter(array_map(fn (AuditEntry $entry) => $entry->support_grant_id, $entries))));

        if ($ids === []) {
            return [];
        }

        return $this->current->runAs($organization, fn (): array => SupportGrant::query()
            ->whereIn('id', $ids)
            ->get(['id', 'public_id', 'reason'])
            ->keyBy('id')
            ->all());
    }

    /**
     * @param  array<int, SupportGrant>  $grants  from supportGrantsOf()
     * @return array<string, mixed>
     */
    public function present(AuditEntry $entry, string $timezone, array $grants = []): array
    {
        $grant = $entry->support_grant_id === null ? null : ($grants[$entry->support_grant_id] ?? null);

        $action = AuditAction::tryFrom($entry->action);

        return [
            'id' => $entry->public_id,
            'occurredAt' => $entry->occurred_at->copy()->setTimezone($timezone)->toIso8601String(),
            'action' => $entry->action,
            'actionLabel' => __($action?->label() ?? $entry->action),
            'group' => $action?->group()->value,
            'actor' => [
                'type' => $entry->actor_type,
                'id' => $entry->actor_public_id,
                'name' => $entry->actor_name,
            ],
            'subject' => $entry->subject_type === null ? null : [
                'type' => $entry->subject_type,
                'id' => $entry->subject_public_id,
                'label' => $entry->subject_label,
            ],
            'changes' => $entry->changes,
            'reason' => $entry->reason,
            'metadata' => $entry->metadata,
            'requestId' => $entry->request_id,
            'ipAddress' => $entry->ip_address,
            'userAgent' => $entry->user_agent,
            // Written while platform staff looked in under a support grant (AUD-08).
            'supportGrant' => $grant === null ? null : [
                'id' => $grant->public_id,
                'reason' => $grant->reason,
            ],
        ];
    }
}
