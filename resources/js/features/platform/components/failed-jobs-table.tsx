import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import type { PlatformFailedJob } from '@/features/platform/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';

export type FailedJobsTableProps = {
    jobs: PlatformFailedJob[];
    onRetry: (job: PlatformFailedJob) => void;
    onForget: (job: PlatformFailedJob) => void;
};

/**
 * Jobs that ran out of attempts, newest first: which job, where and when it
 * failed and the kind of error. Never the payload or the error message.
 */
export function FailedJobsTable({
    jobs,
    onRetry,
    onForget,
}: FailedJobsTableProps) {
    const { t } = useTranslation();
    const { dateTime } = useDateFormat();

    const columns: DataTableColumn<PlatformFailedJob>[] = [
        {
            key: 'job',
            header: t('Job'),
            cell: (row) => (
                <span dir="ltr" className="font-medium">
                    {row.job}
                </span>
            ),
        },
        {
            key: 'queue',
            header: t('Queue'),
            cell: (row) => <span dir="ltr">{row.queue}</span>,
        },
        {
            key: 'organization',
            header: t('Organization'),
            cell: (row) =>
                row.organization ? (
                    <span dir="ltr">/{row.organization}</span>
                ) : (
                    <span className="text-muted-foreground">—</span>
                ),
        },
        {
            key: 'failed',
            header: t('Failed at'),
            cell: (row) => (
                <span className="text-muted-foreground">
                    {dateTime(row.failedAt)}
                </span>
            ),
        },
        {
            key: 'exception',
            header: t('Exception'),
            cell: (row) =>
                row.exception ? (
                    <span dir="ltr">{row.exception}</span>
                ) : (
                    <span className="text-muted-foreground">
                        {t('Unknown')}
                    </span>
                ),
        },
    ];

    return (
        <DataTable
            title={t('Failed jobs')}
            description={t(
                'Jobs that failed after every attempt. Run one again once the cause is fixed, or forget it.',
            )}
            caption={t('Failed jobs')}
            columns={columns}
            rows={jobs}
            getRowKey={(row) => row.uuid}
            emptyTitle={t('No failed jobs.')}
            actionsHeader={t('Actions')}
            rowActionsLabel={(row) => t('Actions for :name', { name: row.job })}
            rowActions={(row) => (
                <>
                    <DropdownMenuItem
                        className="cursor-pointer"
                        data-test="failed-job-retry"
                        onSelect={() => onRetry(row)}
                    >
                        {t('Retry')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        className="cursor-pointer"
                        variant="destructive"
                        data-test="failed-job-forget"
                        onSelect={() => onForget(row)}
                    >
                        {t('Forget')}
                    </DropdownMenuItem>
                </>
            )}
        />
    );
}
