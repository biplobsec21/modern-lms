/** The web address as the server takes it: trimmed, or null when empty. */
export function toWebAddress(value: string): string | null {
    const address = value.trim();

    return address === '' ? null : address;
}
