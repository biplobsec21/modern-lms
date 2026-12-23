/**
 * Whether a saved address may be shown as a link: http and https only, as
 * the server stores them. Anything else is shown as text.
 */
export function isWebAddress(address: string): boolean {
    return /^https?:\/\//i.test(address);
}
