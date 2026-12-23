import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';

export type UsePublicationReport = {
    /** True from the moment the report is asked for until the answer is in. */
    loading: boolean;
    /** Asks the server for the report as the course stands now. */
    load: () => void;
};

/**
 * Loads the course page's `publication` prop (CRS-08), which the server
 * leaves out until it is asked for: checking a course reads every lesson.
 * The report itself arrives as the page prop; this only asks for it and
 * says whether the answer is still on its way.
 */
export function usePublicationReport(): UsePublicationReport {
    const [loading, setLoading] = useState(false);
    // A second request cancels the first, whose `onFinish` still runs.
    const pending = useRef(0);

    const load = () => {
        pending.current += 1;
        setLoading(true);

        router.reload({
            only: ['publication'],
            onFinish: () => {
                pending.current -= 1;

                if (pending.current === 0) {
                    setLoading(false);
                }
            },
        });
    };

    return { loading, load };
}
