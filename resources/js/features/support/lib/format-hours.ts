import type { Translate } from '@/lib/i18n';

/** A grant's length, e.g. "1 hour" or "4 hours". */
export function formatHours(t: Translate, hours: number): string {
    return hours === 1 ? t('1 hour') : t(':hours hours', { hours });
}
