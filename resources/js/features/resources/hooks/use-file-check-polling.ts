import { usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import type { ResourceVersion } from '@/features/resources/types';

/** How often a file that is being checked is looked up again. */
const POLL_INTERVAL_MS = 3000;

/**
 * While a version's file is being checked, reloads only the `resource` and
 * `can` props every 3 seconds, and stops once no check is running (RES-07,
 * SEC-08): the page then shows the download, or that the file was refused,
 * without being reloaded by hand.
 */
export function useFileCheckPolling(versions: ResourceVersion[]) {
    const checking = versions.some(
        (version) => version.file?.state === 'checking',
    );
    const { start, stop } = usePoll(
        POLL_INTERVAL_MS,
        { only: ['resource', 'can'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (!checking) {
            return;
        }

        start();

        return stop;
    }, [checking, start, stop]);
}
