import type { Translate } from '@/lib/i18n';

/** "45 min", "2 h" or "1 h 30 min" in the active language. */
export function formatDuration(
    total: number,
    t: Translate,
    locale: string,
): string {
    const number = new Intl.NumberFormat(locale);
    const hours = Math.floor(total / 60);
    const minutes = total % 60;

    if (hours === 0) {
        return t(':minutes min', { minutes: number.format(minutes) });
    }

    return minutes === 0
        ? t(':hours h', { hours: number.format(hours) })
        : t(':hours h :minutes min', {
              hours: number.format(hours),
              minutes: number.format(minutes),
          });
}
