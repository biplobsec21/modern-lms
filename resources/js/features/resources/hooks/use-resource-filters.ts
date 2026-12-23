import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import {
    NO_RESOURCE_FILTERS,
    sameFilters,
    toQuery,
} from '@/features/resources/lib/resource-filters';
import type { ResourceFilters } from '@/features/resources/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { index } from '@/routes/organization/resources';

const SEARCH_DELAY_MS = 350;

export type ResourceFiltersControl = {
    /** What the controls show: ahead of the server while typing. */
    filters: ResourceFilters;
    /** Selects and the checkbox apply at once; typing waits for a pause. */
    change: (next: ResourceFilters, debounce?: boolean) => void;
    /** Apply what the controls show now (Enter in the search box). */
    apply: () => void;
    /** Drop every filter. */
    clear: () => void;
};

/**
 * The library's filters (RES-04): what the controls show, and the reload
 * that keeps the list and the page address in step with them. A change
 * reloads only the list and always starts on the first page.
 */
export function useResourceFilters(
    applied: ResourceFilters,
): ResourceFiltersControl {
    const organization = useOrganizationSlug();
    const [filters, setFilters] = useState(applied);
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

    const cancelPendingSearch = () => {
        if (timer.current !== null) {
            clearTimeout(timer.current);
            timer.current = null;
        }
    };

    useEffect(() => cancelPendingSearch, []);

    const run = (next: ResourceFilters) => {
        cancelPendingSearch();

        if (sameFilters(next, applied)) {
            return;
        }

        router.get(index.url(organization), toQuery(next), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['resources', 'filters'],
        });
    };

    const change = (next: ResourceFilters, debounce = false) => {
        setFilters(next);
        cancelPendingSearch();

        if (debounce) {
            timer.current = setTimeout(() => run(next), SEARCH_DELAY_MS);
        } else {
            run(next);
        }
    };

    return {
        filters,
        change,
        apply: () => run(filters),
        clear: () => change(NO_RESOURCE_FILTERS),
    };
}
