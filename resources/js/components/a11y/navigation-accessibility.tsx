import { router } from '@inertiajs/react';
import type { Page, SharedPageProps } from '@inertiajs/core';
import { useEffect, useState } from 'react';
import { focusMainContent } from '@/components/a11y/main-content';
import { SkipLink } from '@/components/a11y/skip-link';
import { translate } from '@/lib/i18n';

/**
 * Inertia writes <title> from a React effect plus a 1ms debounce, i.e. shortly
 * after the `navigate` event. Wait a little before reading it.
 */
const TITLE_SETTLE_MS = 100;

/** Two visits are "the same page" when component and path match. */
function pageKey(page: Pick<Page, 'component' | 'url'>): string {
    return `${page.component}|${page.url.split(/[?#]/)[0]}`;
}

function currentTitle(): string {
    return (
        document.title.trim() ||
        document.querySelector('h1')?.textContent?.trim() ||
        ''
    );
}

function focusIsInsideDialog(): boolean {
    return (
        document.activeElement?.closest(
            '[role="dialog"], [role="alertdialog"], [aria-modal="true"]',
        ) != null
    );
}

/**
 * Mounted once in app.tsx (outside the Inertia page tree, so it survives every
 * navigation and cannot use `usePage()`). It renders the skip link and a
 * polite live region, and after each real page change it:
 *
 *  1. announces the new page title, and
 *  2. moves keyboard focus to the main region.
 *
 * It listens to Inertia v3's global `navigate` event, which does not fire for
 * visits that stay on the same URL (partial reloads, form submissions that
 * redirect back, validation errors). Query-string-only changes (filters,
 * pagination) are ignored too, so focus is never stolen mid-task.
 */
export function NavigationAccessibility({
    initialPage,
}: {
    initialPage: Page;
}) {
    const [shared, setShared] = useState(
        initialPage.props as Page<SharedPageProps>['props'],
    );
    const [announcement, setAnnouncement] = useState('');

    useEffect(() => {
        let previousKey = pageKey(initialPage);
        let timer: number | undefined;

        const removeListener = router.on('navigate', (event) => {
            const { page, type } = event.detail;
            const key = pageKey(page);

            setShared(page.props);

            // Keep <html lang dir> right if the locale changes without a full reload.
            document.documentElement.lang = page.props.locale.replace('_', '-');
            document.documentElement.dir = page.props.direction;

            if (type === 'initial' || key === previousKey) {
                previousKey = key;

                return;
            }

            previousKey = key;
            window.clearTimeout(timer);
            // Empty first so an identical title is announced again.
            setAnnouncement('');

            timer = window.setTimeout(() => {
                const title = currentTitle();

                if (title) {
                    setAnnouncement(
                        translate(
                            page.props.translations,
                            'Navigated to :title',
                            { title },
                        ),
                    );
                }

                // Leave focus alone when the new page opened a dialog, or when
                // the URL targets an in-page anchor.
                const hash = window.location.hash.slice(1);
                const hasAnchorTarget =
                    hash !== '' && document.getElementById(hash) !== null;

                if (!focusIsInsideDialog() && !hasAnchorTarget) {
                    focusMainContent();
                }
            }, TITLE_SETTLE_MS);
        });

        return () => {
            window.clearTimeout(timer);
            removeListener();
        };
    }, [initialPage]);

    return (
        <>
            <SkipLink
                label={translate(shared.translations, 'Skip to main content')}
            />
            <div
                className="sr-only"
                role="status"
                aria-live="polite"
                aria-atomic="true"
            >
                {announcement}
            </div>
        </>
    );
}
