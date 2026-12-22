import type { Translate } from '@/lib/i18n';

export type ProgramsEmptyState = {
    title: string;
    description?: string;
};

/** What the programs list says when it has no rows. */
export function programsEmptyState(
    t: Translate,
    searching: boolean,
    canCreate: boolean,
): ProgramsEmptyState {
    if (searching) {
        return {
            title: t('No programs match your search'),
            description: t('Try a different title or code.'),
        };
    }

    return {
        title: t('No programs yet'),
        description: canCreate
            ? t('Create the first program to get started.')
            : undefined,
    };
}
