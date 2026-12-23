import type { ResourceFilters } from '@/features/resources/types';

/** No filter at all: the library without its archived resources. */
export const NO_RESOURCE_FILTERS: ResourceFilters = {
    search: '',
    type: '',
    language: '',
    tag: '',
    availability: '',
    mine: false,
};

/** Whether any filter narrows the library. */
export function isFiltering(filters: ResourceFilters): boolean {
    return (
        filters.search !== '' ||
        filters.type !== '' ||
        filters.language !== '' ||
        filters.tag !== '' ||
        filters.availability !== '' ||
        filters.mine
    );
}

/** The filters as the page address carries them: only the ones in use. */
export function toQuery(
    filters: ResourceFilters,
): Record<string, string | number> {
    const search = filters.search.trim();

    return {
        ...(search === '' ? {} : { search }),
        ...(filters.type === '' ? {} : { type: filters.type }),
        ...(filters.language === '' ? {} : { language: filters.language }),
        ...(filters.tag === '' ? {} : { tag: filters.tag }),
        ...(filters.availability === ''
            ? {}
            : { availability: filters.availability }),
        ...(filters.mine ? { mine: 1 } : {}),
    };
}

/** Whether two sets of filters ask the server for the same list. */
export function sameFilters(a: ResourceFilters, b: ResourceFilters): boolean {
    return (
        a.search.trim() === b.search.trim() &&
        a.type === b.type &&
        a.language === b.language &&
        a.tag === b.tag &&
        a.availability === b.availability &&
        a.mine === b.mine
    );
}
