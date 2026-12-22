import type { Translate } from '@/lib/i18n';

export type CoursesEmptyState = {
    title: string;
    description?: string;
};

/** What the course list says when it has no rows. */
export function coursesEmptyState(
    t: Translate,
    filtering: boolean,
    canCreate: boolean,
): CoursesEmptyState {
    if (filtering) {
        return {
            title: t('No courses match your filters'),
            description: t('Try a different search or clear the filters.'),
        };
    }

    return {
        title: t('No courses yet'),
        description: canCreate
            ? t('Create the first course to get started.')
            : undefined,
    };
}
