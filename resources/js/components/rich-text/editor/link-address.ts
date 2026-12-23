/*
 * Which addresses a link in a document may have (CRS-21): a web address
 * that starts with http:// or https://, or an email link (mailto:). It
 * mirrors App\Domain\RichText\LinkAddress, which has the last word.
 */

const WEB = /^https?:\/\/[^\s/?#]+/i;

const EMAIL = /^mailto:[^\s@?]+@[^\s@?]+\.[^\s@?]+$/i;

/** Visible ASCII only: the server refuses anything else in an address. */
const ASCII = /^[!-~]+$/;

function parses(address: string): boolean {
    try {
        return new URL(address).host !== '';
    } catch {
        return false;
    }
}

/** Whether an address is one a link may have, as it stands. */
export function isLinkAddress(address: string): boolean {
    if (!ASCII.test(address)) {
        return false;
    }

    if (EMAIL.test(address)) {
        return true;
    }

    return WEB.test(address) && parses(address);
}

/**
 * The address to store for what was typed, or null when it is not allowed
 * (`javascript:`, `data:`, no scheme, ...). A web address with letters
 * outside ASCII is stored in its encoded form, which is the form the server
 * accepts.
 */
export function toLinkAddress(typed: string): string | null {
    const address = typed.trim();

    if (isLinkAddress(address)) {
        return address;
    }

    if (WEB.test(address) && !/\s/.test(address) && parses(address)) {
        const encoded = new URL(address).href;

        return isLinkAddress(encoded) ? encoded : null;
    }

    return null;
}
