import { useState } from 'react';
import { FailedJobsTable } from '@/features/platform/components/failed-jobs-table';
import { ForgetFailedJobDialog } from '@/features/platform/components/forget-failed-job-dialog';
import { RetryFailedJobDialog } from '@/features/platform/components/retry-failed-job-dialog';
import type { PlatformFailedJob } from '@/features/platform/types';

export type FailedJobsSectionProps = {
    jobs: PlatformFailedJob[];
};

type FailedJobDialog = 'retry' | 'forget';

/** The failed job list with its retry and forget confirmations. */
export function FailedJobsSection({ jobs }: FailedJobsSectionProps) {
    // The job stays selected after a dialog closes, so its text does not
    // change while the closing animation runs.
    const [dialog, setDialog] = useState<FailedJobDialog | null>(null);
    const [selected, setSelected] = useState<PlatformFailedJob | null>(null);

    const open = (next: FailedJobDialog, row: PlatformFailedJob) => {
        setSelected(row);
        setDialog(next);
    };

    const dialogProps = (name: FailedJobDialog) => ({
        open: dialog === name,
        onOpenChange: (isOpen: boolean) => setDialog(isOpen ? name : null),
    });

    return (
        <>
            <FailedJobsTable
                jobs={jobs}
                onRetry={(row) => open('retry', row)}
                onForget={(row) => open('forget', row)}
            />

            <RetryFailedJobDialog job={selected} {...dialogProps('retry')} />
            <ForgetFailedJobDialog job={selected} {...dialogProps('forget')} />
        </>
    );
}
