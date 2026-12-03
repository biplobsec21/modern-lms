import { useState } from 'react';
import type { ReactNode } from 'react';
import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { StatusBadge } from '@/components/data/status-badge';
import { Button } from '@/components/ui/button';
import { AuditEntryDetails } from '@/features/audit/components/audit-entry-details';
import type { AuditEntry } from '@/features/audit/types';
import { useTranslation } from '@/hooks/use-translation';

export type AuditTableProps = {
    entries: AuditEntry[];
    /** The organization's time zone; times are shown in it. */
    timezone: string;
    emptyTitle: string;
    emptyDescription?: string;
    toolbar?: ReactNode;
};

/**
 * The audit history, newest first, with a details panel per entry.
 */
export function AuditTable({
    entries,
    timezone,
    emptyTitle,
    emptyDescription,
    toolbar,
}: AuditTableProps) {
    const { t, locale } = useTranslation();
    const [selected, setSelected] = useState<AuditEntry | null>(null);
    const timeFormat = new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: timezone,
    });

    const formatTime = (entry: AuditEntry) =>
        timeFormat.format(new Date(entry.occurredAt));

    const actorName = (entry: AuditEntry) =>
        entry.actor.name ??
        (entry.actor.type === 'guest' ? t('Guest') : t('System'));

    const columns: DataTableColumn<AuditEntry>[] = [
        {
            key: 'time',
            header: t('Time'),
            className: 'whitespace-nowrap',
            cell: (row) => (
                <time
                    dateTime={row.occurredAt}
                    className="tabular text-muted-foreground"
                >
                    {formatTime(row)}
                </time>
            ),
        },
        {
            key: 'action',
            header: t('Action'),
            cell: (row) => (
                <span className="font-medium">{row.actionLabel}</span>
            ),
        },
        {
            key: 'actor',
            header: t('Actor'),
            cell: (row) =>
                row.actor.type === 'user' ? (
                    actorName(row)
                ) : (
                    <StatusBadge tone="neutral">{actorName(row)}</StatusBadge>
                ),
        },
        {
            key: 'subject',
            header: t('Record'),
            cell: (row) =>
                row.subject ? (
                    <span>{row.subject.label ?? row.subject.id}</span>
                ) : (
                    <span className="text-muted-foreground">
                        <span aria-hidden="true">—</span>
                        <span className="sr-only">{t('None')}</span>
                    </span>
                ),
        },
        {
            key: 'details',
            header: <span className="sr-only">{t('Details')}</span>,
            align: 'right',
            cell: (row) => (
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={() => setSelected(row)}
                    aria-label={t('Details of :action at :time', {
                        action: row.actionLabel,
                        time: formatTime(row),
                    })}
                >
                    {t('Details')}
                </Button>
            ),
        },
    ];

    return (
        <>
            <DataTable
                title={t('History')}
                caption={t('Audit log')}
                columns={columns}
                rows={entries}
                getRowKey={(row) => row.id}
                emptyTitle={emptyTitle}
                emptyDescription={emptyDescription}
                toolbar={toolbar}
            />
            <AuditEntryDetails
                entry={selected}
                time={selected ? formatTime(selected) : ''}
                actorName={selected ? actorName(selected) : ''}
                onClose={() => setSelected(null)}
            />
        </>
    );
}
