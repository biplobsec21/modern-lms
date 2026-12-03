import type { Translate } from '@/lib/i18n';

export type UsersEmptyState = {
    title: string;
    description?: string;
};

/** What the users list says when it has no rows. */
export function usersEmptyState(
    t: Translate,
    searching: boolean,
    canCreate: boolean,
): UsersEmptyState {
    if (searching) {
        return {
            title: t('No users match your search'),
            description: t('Try a different name or mobile number.'),
        };
    }

    return {
        title: t('No users yet'),
        description: canCreate
            ? t('Add the first user to get started.')
            : undefined,
    };
}
