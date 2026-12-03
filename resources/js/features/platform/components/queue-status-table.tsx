import { TriangleAlert } from 'lucide-react';
import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { StatusBadge } from '@/components/data/status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { formatWait } from '@/features/platform/lib/format-wait';
import type {
    PlatformQueue,
    PlatformQueueName,
    PlatformQueueStatus,
} from '@/features/platform/types';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';

const queueLabels: Record<PlatformQueueName, TranslationKey> = {
    assessments: 'Assessments',
    notifications: 'Notifications',
    default: 'Default',
    bulk: 'Bulk work',
};

export type QueueStatusTableProps = {
    status: PlatformQueueStatus;
};

/**
 * Whether workers are running, and per queue (highest priority first) how
 * many jobs wait and roughly how long a new job waits.
 */
export function QueueStatusTable({ status }: QueueStatusTableProps) {
    const { t, locale } = useTranslation();
    const number = new Intl.NumberFormat(locale);

    const columns: DataTableColumn<PlatformQueue>[] = [
        {
            key: 'queue',
            header: t('Queue'),
            cell: (row) => (
                <span className="flex flex-col">
                    <span className="font-medium">
                        {t(queueLabels[row.name])}
                    </span>
                    <span dir="ltr" className="text-xs text-muted-foreground">
                        {row.name}
                    </span>
                </span>
            ),
        },
        {
            key: 'pending',
            header: t('Pending jobs'),
            align: 'right',
            cell: (row) => (
                <span className="tabular">{number.format(row.pending)}</span>
            ),
        },
        {
            key: 'wait',
            header: t('Estimated wait'),
            align: 'right',
            cell: (row) => (
                <span
                    className={
                        row.waitSeconds === null
                            ? 'text-muted-foreground'
                            : 'tabular'
                    }
                >
                    {formatWait(row.waitSeconds, t, locale)}
                </span>
            ),
        },
    ];

    return (
        <div className="flex flex-col gap-4">
            {status.workersRunning ? null : (
                <Alert
                    role="status"
                    className="border-warning/40 bg-warning-soft text-warning"
                    data-test="queue-workers-stopped"
                >
                    <TriangleAlert aria-hidden="true" />
                    <AlertTitle>{t('Workers are not running')}</AlertTitle>
                    <AlertDescription className="text-warning">
                        {t(
                            'Jobs wait in their queue until the workers start again. Nothing is lost.',
                        )}
                    </AlertDescription>
                </Alert>
            )}

            <DataTable
                title={t('Queue status')}
                description={t('Highest priority first.')}
                caption={t('Queue status')}
                toolbar={
                    status.workersRunning ? (
                        <StatusBadge tone="success">
                            {t('Workers running')}
                        </StatusBadge>
                    ) : (
                        <StatusBadge tone="warning">
                            {t('Workers stopped')}
                        </StatusBadge>
                    )
                }
                columns={columns}
                rows={status.queues}
                getRowKey={(row) => row.name}
                emptyTitle={t('No queues configured.')}
            />
        </div>
    );
}
