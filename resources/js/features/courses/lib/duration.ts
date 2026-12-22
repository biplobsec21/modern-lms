import type { Translate } from '@/lib/i18n';

/** A duration in minutes as the two values of the hours and minutes inputs. */
export function splitDuration(total: number | null): {
    hours: string;
    minutes: string;
} {
    if (total === null || total <= 0) {
        return { hours: '', minutes: '' };
    }

    const hours = Math.floor(total / 60);
    const minutes = total % 60;

    return {
        hours: hours > 0 ? String(hours) : '',
        minutes: minutes > 0 ? String(minutes) : '',
    };
}

/**
 * The hours and minutes inputs as one number of minutes. Both empty means
 * no duration (null); one empty counts as zero.
 */
export function joinDuration(hours: unknown, minutes: unknown): number | null {
    const part = (value: unknown) =>
        typeof value === 'string' ? value.trim() : '';
    const [h, m] = [part(hours), part(minutes)];

    if (h === '' && m === '') {
        return null;
    }

    const total = Number(h || 0) * 60 + Number(m || 0);

    return Number.isFinite(total) ? total : null;
}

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
