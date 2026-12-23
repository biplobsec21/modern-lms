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
