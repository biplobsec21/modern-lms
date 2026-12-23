import { useRef } from 'react';
import { Button } from '@/components/ui/button';
import { ResourcesFilters } from '@/features/resources/components/resources-filters';
import { ResourcesTable } from '@/features/resources/components/resources-table';
import { useResourceFilters } from '@/features/resources/hooks/use-resource-filters';
import { isFiltering } from '@/features/resources/lib/resource-filters';
import { resourcesEmptyState } from '@/features/resources/lib/resources-empty-state';
import type {
    ResourceFilterOptions,
    ResourceFilters,
    ResourceRow,
} from '@/features/resources/types';
import { useTranslation } from '@/hooks/use-translation';

export type ResourceLibraryProps = {
    resources: ResourceRow[];
    /** The filters the server applied. */
    filters: ResourceFilters;
    options: ResourceFilterOptions;
    canCreate: boolean;
};

/**
 * The library's list with its filters (RES-04). When nothing matches, the
 * empty state offers "Clear filters", which also empties the controls and
 * sends focus to the search box, since the button itself goes away.
 */
export function ResourceLibrary({
    resources,
    filters,
    options,
    canCreate,
}: ResourceLibraryProps) {
    const { t } = useTranslation();
    const control = useResourceFilters(filters);
    const search = useRef<HTMLInputElement>(null);
    const filtering = isFiltering(filters);
    const empty = resourcesEmptyState(t, filtering, canCreate);

    const clear = () => {
        control.clear();
        search.current?.focus();
    };

    return (
        <ResourcesTable
            resources={resources}
            emptyTitle={empty.title}
            emptyDescription={empty.description}
            emptyAction={
                filtering ? (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        data-test="clear-filters"
                        onClick={clear}
                    >
                        {t('Clear filters')}
                    </Button>
                ) : null
            }
            toolbar={
                <ResourcesFilters
                    control={control}
                    options={options}
                    searchRef={search}
                />
            }
        />
    );
}
