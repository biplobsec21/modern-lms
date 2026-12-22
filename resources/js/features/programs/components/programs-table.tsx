import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { StatusBadge } from '@/components/data/status-badge';
import type { ProgramSummary } from '@/features/programs/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/organization/programs';

export type ProgramsTableProps = {
    programs: ProgramSummary[];
    emptyTitle: string;
    emptyDescription?: string;
    /** Search shown in the table's toolbar. */
    toolbar?: ReactNode;
};

/**
 * The organization's programs, each linking to its page. Codes, titles and
 * owner names are organization data and are rendered as-is.
 */
export function ProgramsTable({
    programs,
    emptyTitle,
    emptyDescription,
    toolbar,
}: ProgramsTableProps) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const number = new Intl.NumberFormat(locale);

    const columns: DataTableColumn<ProgramSummary>[] = [
        {
            key: 'code',
            header: t('Code'),
            cell: (row) => <span className="tabular">{row.code}</span>,
        },
        {
            key: 'title',
            header: t('Title'),
            cell: (row) => (
                <Link
                    href={show([organization, row.id])}
                    className="font-medium underline-offset-4 hover:underline"
                >
                    {row.title}
                </Link>
            ),
        },
        {
            key: 'courses',
            header: t('Courses'),
            align: 'right',
            cell: (row) => (
                <span className="tabular">{number.format(row.courses)}</span>
            ),
        },
        {
            key: 'owner',
            header: t('Owner'),
            cell: (row) =>
                row.owner ?? (
                    <span className="text-muted-foreground">
                        {t('No current owner')}
                    </span>
                ),
        },
        {
            key: 'status',
            header: t('Status'),
            cell: (row) => (
                <StatusBadge tone="neutral" variant="plain">
                    {row.status}
                </StatusBadge>
            ),
        },
    ];

    return (
        <DataTable
            title={t('All programs')}
            caption={t('Programs')}
            columns={columns}
            rows={programs}
            getRowKey={(row) => row.id}
            emptyTitle={emptyTitle}
            emptyDescription={emptyDescription}
            toolbar={toolbar}
        />
    );
}
