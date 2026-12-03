import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import type { PlatformFailedJob } from '@/features/platform/types';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/platform/queues/failed';

export type ForgetFailedJobDialogProps = {
    job: Pick<PlatformFailedJob, 'uuid' | 'job'> | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms deleting a failed job for good. */
export function ForgetFailedJobDialog({
    job,
    open,
    onOpenChange,
}: ForgetFailedJobDialogProps) {
    const { t } = useTranslation();
    const [processing, setProcessing] = useState(false);

    const confirm = () => {
        if (!job) {
            return;
        }

        router.visit(destroy(job.uuid), {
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
            title={t('Delete this failed job?')}
            description={
                job
                    ? t(':job will not run again. This cannot be undone.', {
                          job: job.job,
                      })
                    : ''
            }
            cancelLabel={t('Keep it')}
            confirmLabel={t('Delete job')}
            confirmTestId="failed-job-forget-confirm"
            processing={processing}
            onConfirm={confirm}
        />
    );
}
