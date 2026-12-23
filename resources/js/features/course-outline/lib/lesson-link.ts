/** The web address as the server takes it: trimmed, or null when empty. */
export function toWebAddress(value: string): string | null {
    const address = value.trim();

    return address === '' ? null : address;
}

/**
 * Whether a saved address may be shown as a link: http and https only, as
 * the server stores them. Anything else is shown as text.
 */
export function isWebAddress(address: string): boolean {
    return /^https?:\/\//i.test(address);
}
