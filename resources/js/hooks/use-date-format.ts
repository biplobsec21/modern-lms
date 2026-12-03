import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';

type DateInput = string | number | Date;

export type DateFormat = {
    /** Date and time, e.g. "3 Dec 2026, 10:30 am". */
    dateTime: (value: DateInput) => string;
    /** Date only, e.g. "3 Dec 2026". */
    date: (value: DateInput) => string;
    /** Time only, e.g. "10:30 am". */
    time: (value: DateInput) => string;
    /**
     * A calendar date sent as "YYYY-MM-DD" (a period's start, for example).
     * It has no time or zone, so it is never shifted to another day.
     */
    day: (value: string) => string;
    /**
     * Date and time in another organization's zone, for pages outside an
     * organization that list several (the platform console).
     */
    dateTimeIn: (value: DateInput, timeZone: string) => string;
    /** The IANA time zone timestamps are shown in. */
    timeZone: string;
};

const formatters = new Map<string, Intl.DateTimeFormat>();

/**
 * One shared formatter per locale, zone and style. A zone the browser does
 * not know falls back to the browser's own zone instead of throwing.
 */
function formatter(
    locale: string,
    timeZone: string | undefined,
    options: Intl.DateTimeFormatOptions,
): Intl.DateTimeFormat {
    const key = JSON.stringify([locale, timeZone ?? '', options]);
    let cached = formatters.get(key);

    if (!cached) {
        try {
            cached = new Intl.DateTimeFormat(locale, { ...options, timeZone });
        } catch {
            cached = new Intl.DateTimeFormat(locale, options);
        }

        formatters.set(key, cached);
    }

    return cached;
}

/** UTC midnight of a "YYYY-MM-DD" date, or null when it is not one. */
function utcDay(value: string): Date | null {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);

    if (!match) {
        return null;
    }

    return new Date(
        Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])),
    );
}

/**
 * The only way to show a date or time on screen. Timestamps (UTC ISO
 * strings from the server) are shown in the current organization's time
 * zone, or the browser's zone outside an organization, in the active
 * interface language.
 *
 *     const { dateTime, day } = useDateFormat();
 *     dateTime(invitation.expiresAt);
 *     day(period.startsOn);
 */
export function useDateFormat(): DateFormat {
    const { locale, currentOrganization } = usePage().props;
    const organizationZone = currentOrganization?.timezone;

    return useMemo(() => {
        const zone = organizationZone || undefined;
        const dateTimeFormat = formatter(locale, zone, {
            dateStyle: 'medium',
            timeStyle: 'short',
        });
        const dateFormat = formatter(locale, zone, { dateStyle: 'medium' });
        const timeFormat = formatter(locale, zone, { timeStyle: 'short' });
        const dayFormat = formatter(locale, 'UTC', { dateStyle: 'medium' });

        return {
            dateTime: (value) => dateTimeFormat.format(new Date(value)),
            date: (value) => dateFormat.format(new Date(value)),
            time: (value) => timeFormat.format(new Date(value)),
            day: (value) => {
                const date = utcDay(value);

                return date ? dayFormat.format(date) : value;
            },
            dateTimeIn: (value, timeZone) =>
                formatter(locale, timeZone || undefined, {
                    dateStyle: 'medium',
                    timeStyle: 'short',
                }).format(new Date(value)),
            timeZone: dateTimeFormat.resolvedOptions().timeZone,
        };
    }, [locale, organizationZone]);
}
