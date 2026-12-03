import { usePage } from '@inertiajs/react';
import { translate } from '@/lib/i18n';
import type { TextDirection, Translate } from '@/lib/i18n';

export type UseTranslationReturn = {
    t: Translate;
    locale: string;
    direction: TextDirection;
};

/**
 * Interface-string translation for the active locale.
 *
 *     const { t } = useTranslation();
 *     t('Navigated to :title', { title: 'Dashboard' });
 */
export function useTranslation(): UseTranslationReturn {
    const { translations, locale, direction } = usePage().props;

    return {
        t: (key, replacements) => translate(translations, key, replacements),
        locale,
        direction,
    };
}
