import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export const MAIN_CONTENT_ID = 'main-content';

/**
 * The single <main> landmark of a layout. It is the skip-link target and
 * receives focus after each page navigation, so every layout must render
 * exactly one of these.
 */
export function MainContent({ className, ...props }: ComponentProps<'main'>) {
    return (
        <main
            {...props}
            id={MAIN_CONTENT_ID}
            tabIndex={-1}
            className={cn('outline-none', className)}
        />
    );
}

/**
 * Move focus to the main region (or the best available fallback) without
 * scrolling, so Inertia's scroll reset / restoration is left untouched.
 */
export function focusMainContent(): boolean {
    const target =
        document.getElementById(MAIN_CONTENT_ID) ??
        document.querySelector<HTMLElement>('main') ??
        document.querySelector<HTMLElement>('h1');

    if (!target) {
        return false;
    }

    if (!target.hasAttribute('tabindex')) {
        target.setAttribute('tabindex', '-1');
    }

    target.focus({ preventScroll: true });

    return document.activeElement === target;
}
