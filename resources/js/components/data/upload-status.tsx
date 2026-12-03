import { CircleAlert } from 'lucide-react';
import { StatusBadge } from '@/components/data/status-badge';
import { Spinner } from '@/components/ui/spinner';
import { useUploadState } from '@/hooks/use-upload-state';
import type { PendingUpload } from '@/types/files';

export type UploadStatusProps = {
    upload: PendingUpload | null;
};

/**
 * Where the newest upload stands: being checked, or refused. A polite live
 * region, so the change from "being checked" to refused is announced.
 */
export function UploadStatus({ upload }: UploadStatusProps) {
    const description = useUploadState(upload);

    return (
        <div role="status" aria-live="polite" data-test="upload-status">
            {upload && description?.isPending ? (
                <p className="flex min-w-0 items-center gap-2 text-xs">
                    <StatusBadge tone={description.tone}>
                        {description.label}
                    </StatusBadge>
                    <Spinner className="size-3.5 text-muted-foreground" />
                    <span className="truncate text-muted-foreground">
                        {upload.name}
                    </span>
                </p>
            ) : null}

            {upload && description?.isRefused ? (
                <p className="flex min-w-0 items-start gap-1.5 text-xs text-danger">
                    <CircleAlert
                        aria-hidden="true"
                        className="mt-px size-3.5 shrink-0"
                    />
                    <span className="min-w-0">
                        {description.label}{' '}
                        <span className="break-all text-muted-foreground">
                            ({upload.name})
                        </span>
                    </span>
                </p>
            ) : null}
        </div>
    );
}
