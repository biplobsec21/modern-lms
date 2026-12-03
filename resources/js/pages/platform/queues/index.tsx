import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Pagination } from '@/components/data/pagination';
import { FailedJobsSection } from '@/features/platform/components/failed-jobs-section';
import { QueueStatusTable } from '@/features/platform/components/queue-status-table';
import type {
    PaginatedPlatformFailedJobs,
    PlatformQueueStatus,
} from '@/features/platform/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index } from '@/routes/platform/queues';

/*
 * Platform console (administrators): background job queues, whether workers
 * run, and failed jobs to retry or forget.
 */

type Props = {
    status: PlatformQueueStatus;
    failedJobs: PaginatedPlatformFailedJobs;
};

export default function PlatformQueuesIndex({ status, failedJobs }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Queues')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Queues')}
                    description={t(
                        'Background jobs waiting to run, and jobs that failed. Job contents and error messages are never shown.',
                    )}
                />

                <QueueStatusTable status={status} />

                <FailedJobsSection jobs={failedJobs.data} />

                <Pagination
                    meta={failedJobs.meta}
                    emptyLabel={t('No failed jobs.')}
                />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
PlatformQueuesIndex.layout = (props: { translations?: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Queues'),
            href: index(),
        },
    ],
});
