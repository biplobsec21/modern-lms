/**
 * A changed value as text: empty values as a dash, lists and objects as
 * compact JSON. Values are already redacted by the server.
 */
export function formatAuditValue(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    if (typeof value === 'string') {
        return value;
    }

    if (typeof value === 'number' || typeof value === 'boolean') {
        return String(value);
    }

    return JSON.stringify(value);
}

/** Query parameters for the filters that are set. */
export function activeAuditFilters(
    filters: Record<string, string | null>,
): Record<string, string> {
    return Object.fromEntries(
        Object.entries(filters).filter(
            (entry): entry is [string, string] =>
                entry[1] !== null && entry[1] !== '',
        ),
    );
}
