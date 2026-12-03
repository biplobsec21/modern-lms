import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import type { PlatformFailedJob } from '@/features/platform/types';
import { useTranslation } from '@/hooks/use-translation';
import { retry } from '@/routes/platform/queues/failed';

export type RetryFailedJobDialogProps = {
    job: Pick<PlatformFailedJob, 'uuid' | 'job' | 'queue'> | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms putting a failed job back on its own queue. */
export function RetryFailedJobDialog({
    job,
    open,
    onOpenChange,
}: RetryFailedJobDialogProps) {
    const { t } = useTranslation();
    const [processing, setProcessing] = useState(false);

    const confirm = () => {
        if (!job) {
            return;
        }

        router.visit(retry(job.uuid), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <ConfirmDialog
            open={open}
            onOpenChange={onOpenChange}
            title={t('Run this job again?')}
            description={
                job
                    ? t(
                          ':job goes back on the :queue queue and runs when a worker picks it up.',
                          { job: job.job, queue: job.queue },
                      )
                    : ''
            }
            cancelLabel={t('Cancel')}
            confirmLabel={t('Retry job')}
            confirmVariant="default"
            confirmTestId="failed-job-retry-confirm"
            processing={processing}
            onConfirm={confirm}
        />
    );
}
