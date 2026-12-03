import type { MouseEvent } from 'react';
import {
    focusMainContent,
    MAIN_CONTENT_ID,
} from '@/components/a11y/main-content';

/**
 * First focusable element on every page. Hidden until it receives keyboard
 * focus, then jumps past the navigation to the main region.
 */
export function SkipLink({ label }: { label: string }) {
    const skip = (event: MouseEvent<HTMLAnchorElement>) => {
        // Handled in JS so the URL hash (and Inertia's history) stays clean.
        if (focusMainContent()) {
            event.preventDefault();
            document
                .getElementById(MAIN_CONTENT_ID)
                ?.scrollIntoView({ block: 'start' });
        }
    };

    return (
        <a
            href={`#${MAIN_CONTENT_ID}`}
            onClick={skip}
            className="sr-only rounded-md bg-background text-sm font-medium text-foreground shadow-md focus:not-sr-only focus:fixed focus:start-2 focus:top-2 focus:z-[100] focus:px-4 focus:py-2"
        >
            {label}
        </a>
    );
}
