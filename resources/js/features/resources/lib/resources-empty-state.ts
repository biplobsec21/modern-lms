import type { Translate } from '@/lib/i18n';

export type ResourcesEmptyState = {
    title: string;
    description?: string;
};

/** What the library says when it has no rows. */
export function resourcesEmptyState(
    t: Translate,
    filtering: boolean,
    canCreate: boolean,
): ResourcesEmptyState {
    if (filtering) {
        return {
            title: t('No resources match your filters'),
            description: t('Try a different search or clear the filters.'),
        };
    }

    return {
        title: t('The library is empty'),
        description: canCreate
            ? t('Use "Add resource" to add the first one.')
            : undefined,
    };
}
