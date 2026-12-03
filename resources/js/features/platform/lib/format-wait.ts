import type { Translate } from '@/lib/i18n';

/**
 * An estimated wait as "0 s", "45 s", "3 min" or "1 h 5 min", in the
 * active language. Minutes are rounded; null means not measured yet.
 */
export function formatWait(
    seconds: number | null,
    t: Translate,
    locale: string,
): string {
    if (seconds === null) {
        return t('Not measured yet');
    }

    const number = new Intl.NumberFormat(locale);
    const whole = Math.max(0, Math.round(seconds));

    if (whole < 60) {
        return t(':seconds s', { seconds: number.format(whole) });
    }

    const totalMinutes = Math.round(whole / 60);

    if (totalMinutes < 60) {
        return t(':minutes min', { minutes: number.format(totalMinutes) });
    }

    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;

    return minutes === 0
        ? t(':hours h', { hours: number.format(hours) })
        : t(':hours h :minutes min', {
              hours: number.format(hours),
              minutes: number.format(minutes),
          });
}
