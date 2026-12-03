import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { StatusBadge } from '@/components/data/status-badge';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import {
    enrollmentStatusLabel,
    enrollmentStatusTone,
} from '@/features/dashboard/lib/enrollment-status';
import type { Enrollment } from '@/features/dashboard/types';
import { useTranslation } from '@/hooks/use-translation';

export type RecentEnrollmentsTableProps = {
    enrollments: Enrollment[];
};

/** The latest enrollments with a status column and a row actions menu. */
export function RecentEnrollmentsTable({
    enrollments,
}: RecentEnrollmentsTableProps) {
    const { t, locale } = useTranslation();
    const dateFormat = new Intl.DateTimeFormat(locale, { dateStyle: 'medium' });

    const columns: DataTableColumn<Enrollment>[] = [
        {
            key: 'learner',
            header: t('Learner'),
            cell: (row) => <span className="font-medium">{row.learner}</span>,
        },
        { key: 'course', header: t('Course'), cell: (row) => row.course },
        {
            key: 'batch',
            header: t('Batch'),
            cell: (row) => (
                <span className="text-muted-foreground">{row.batch}</span>
            ),
        },
        {
            key: 'enrolledOn',
            header: t('Enrolled on'),
            cell: (row) => (
                <span className="text-muted-foreground">
                    {dateFormat.format(new Date(row.enrolledOn))}
                </span>
            ),
        },
        {
            key: 'status',
            header: t('Status'),
            cell: (row) => (
                <StatusBadge
                    tone={enrollmentStatusTone[row.status]}
                    variant="plain"
                >
                    {t(enrollmentStatusLabel[row.status])}
                </StatusBadge>
            ),
        },
    ];

    return (
        <DataTable
            title={t('Recent enrollments')}
            description={t('The latest learners added to a batch.')}
            caption={t('Recent enrollments')}
            columns={columns}
            rows={enrollments}
            getRowKey={(row) => row.id}
            emptyTitle={t('No enrollments yet')}
            actionsHeader={t('Actions')}
            rowActionsLabel={(row) =>
                t('Actions for :name', { name: row.learner })
            }
            rowActions={() => (
                <>
                    <DropdownMenuItem disabled>
                        {t('View learner')}
                    </DropdownMenuItem>
                    <DropdownMenuItem disabled>
                        {t('View batch')}
                    </DropdownMenuItem>
                </>
            )}
        />
    );
}
