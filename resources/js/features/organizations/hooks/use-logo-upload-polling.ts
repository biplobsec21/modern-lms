import { router, usePoll } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import type { PendingUpload } from '@/types/files';

/** How often a logo that is being checked is looked up again. */
const POLL_INTERVAL_MS = 3000;

/**
 * While the newest logo upload is being checked, reloads only the `profile`
 * and `logoUpload` props every 3 seconds, and stops once it is no longer
 * pending (ORG-09, SEC-08). When the check ends with the logo in use, the
 * shared organization props are reloaded once, so the sidebar and the
 * organization switcher show the new logo too.
 */
export function useLogoUploadPolling(logoUpload: PendingUpload | null) {
    const isPending = logoUpload?.state === 'pending';
    const { start, stop } = usePoll(
        POLL_INTERVAL_MS,
        { only: ['profile', 'logoUpload'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (!isPending) {
            return;
        }

        start();

        return stop;
    }, [isPending, start, stop]);

    const wasPending = useRef(isPending);

    useEffect(() => {
        if (wasPending.current && logoUpload === null) {
            router.reload({
                only: ['currentOrganization', 'organizations'],
                showProgress: false,
            });
        }

        wasPending.current = isPending;
    }, [isPending, logoUpload]);
}
