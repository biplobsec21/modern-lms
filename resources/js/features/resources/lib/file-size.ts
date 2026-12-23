const KILOBYTE = 1024;
const MEGABYTE = 1024 * 1024;

/**
 * A file size for reading: whole kilobytes below one megabyte, megabytes
 * with at most one decimal above ("340 kB", "2.4 MB"), written the way the
 * interface language writes numbers and units.
 */
export function formatFileSize(bytes: number, locale: string): string {
    const megabytes = bytes >= MEGABYTE;

    return new Intl.NumberFormat(locale, {
        style: 'unit',
        unit: megabytes ? 'megabyte' : 'kilobyte',
        unitDisplay: 'short',
        maximumFractionDigits: megabytes ? 1 : 0,
    }).format(
        megabytes ? bytes / MEGABYTE : Math.max(1, Math.ceil(bytes / KILOBYTE)),
    );
}
