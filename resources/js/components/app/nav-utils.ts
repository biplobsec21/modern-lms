import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

/** `page` for the page itself, `true` for a page below it, else undefined. */
export type CurrentState = 'page' | 'true' | undefined;

export type GetCurrentState = (href: NavItem['href']) => CurrentState;

/** Muted icons that take the accent colour on the active entry. */
export const navIconClasses =
    '[&>svg]:text-muted-foreground data-[active=true]:[&>svg]:text-accent-strong';

function pathOf(href: NavItem['href']): string {
    const url = toUrl(href);

    if (url.startsWith('http')) {
        try {
            return new URL(url).pathname;
        } catch {
            return url;
        }
    }

    return url.split(/[?#]/)[0];
}

/**
 * Builds the `aria-current` lookup for the current path: `page` on an exact
 * match, `true` when the current page sits below the link.
 */
export function currentStateFor(currentUrl: string): GetCurrentState {
    return (href) => {
        const path = pathOf(href);

        if (path === currentUrl) {
            return 'page';
        }

        return path !== '/' &&
            currentUrl.startsWith(`${path.replace(/\/$/, '')}/`)
            ? 'true'
            : undefined;
    };
}

/**
 * Keeps items whose title contains `needle` (already lower-cased), and
 * groups with at least one matching child (with only those children).
 */
export function filterNavItems(items: NavItem[], needle: string): NavItem[] {
    return items.flatMap((item) => {
        if (item.title.toLocaleLowerCase().includes(needle)) {
            return [item];
        }

        const children = item.items ? filterNavItems(item.items, needle) : [];

        return children.length > 0 ? [{ ...item, items: children }] : [];
    });
}
