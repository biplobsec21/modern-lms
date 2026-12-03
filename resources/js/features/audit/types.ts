import type { PaginationMeta } from '@/types/pagination';

/** Types for the organization audit history (openspec: audit-trail, AUD-04). */

export type AuditChange = {
    from: unknown;
    to: unknown;
};

/** One entry, as `AuditHistory::present()` sends it. */
export type AuditEntry = {
    /** Public identifier of the entry. */
    id: string;
    /** ISO 8601 in the organization's time zone. */
    occurredAt: string;
    action: string;
    actionLabel: string;
    group: string | null;
    actor: {
        type: 'user' | 'guest' | 'system';
        id: string | null;
        name: string | null;
    };
    subject: {
        type: string;
        id: string | null;
        label: string | null;
    } | null;
    changes: Record<string, AuditChange> | null;
    reason: string | null;
    metadata: Record<string, unknown> | null;
    requestId: string | null;
    ipAddress: string | null;
    userAgent: string | null;
    /**
     * The support grant platform staff acted under (PRV-16), or null for
     * an ordinary entry.
     */
    supportGrant: {
        /** Public identifier of the grant. */
        id: string;
        reason: string;
    } | null;
};

export type PaginatedAuditEntries = {
    data: AuditEntry[];
    meta: PaginationMeta;
};

export type AuditFilters = {
    from: string | null;
    to: string | null;
    actor: string | null;
    action: string | null;
    group: string | null;
    subject: string | null;
};

export type AuditFilterOptions = {
    actors: { id: string; name: string }[];
    groups: { value: string; label: string }[];
    actions: { value: string; label: string; group: string }[];
};

export type AuditAbilities = {
    export: boolean;
};
