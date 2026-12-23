import { useState } from 'react';
import type { FocusEvent, KeyboardEvent } from 'react';
import type { TextDirection } from '@/lib/i18n';

const ITEM = '[data-toolbar-item]';

export type RovingFocus = {
    /** The name of the control that Tab reaches. */
    tabStop: string;
    onKeyDown: (event: KeyboardEvent<HTMLElement>) => void;
    onFocus: (event: FocusEvent<HTMLElement>) => void;
};

/**
 * Keyboard movement inside a toolbar (A11Y-05): the toolbar is one stop in
 * the tab order, the Left and Right arrows move between its controls (the
 * other way round in a right-to-left language), Home and End go to the
 * first and the last. The control that had focus last is the one Tab comes
 * back to. Controls are the elements marked `data-toolbar-item="<name>"`,
 * and they stay focusable when they do not apply, so the order never
 * changes under the user.
 *
 * @param first      The name of the control Tab reaches at the start.
 * @param direction  The direction the page is read in.
 */
export function useRovingFocus(
    first: string,
    direction: TextDirection,
): RovingFocus {
    const [current, setCurrent] = useState(first);

    /** The control an event came from, when it is one of this toolbar's. */
    const controlOf = (
        toolbar: HTMLElement,
        target: EventTarget,
    ): HTMLElement | null => {
        // An open menu is drawn outside the toolbar but its events still
        // pass through here: those are not the toolbar's to handle.
        if (!(target instanceof HTMLElement) || !toolbar.contains(target)) {
            return null;
        }

        return target.closest<HTMLElement>(ITEM);
    };

    const onKeyDown = (event: KeyboardEvent<HTMLElement>) => {
        const toolbar = event.currentTarget;
        const control = controlOf(toolbar, event.target);

        if (
            control === null ||
            event.altKey ||
            event.ctrlKey ||
            event.metaKey
        ) {
            return;
        }

        const controls = Array.from(
            toolbar.querySelectorAll<HTMLElement>(ITEM),
        );
        const index = controls.indexOf(control);
        const forward = direction === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
        const backward = direction === 'rtl' ? 'ArrowRight' : 'ArrowLeft';

        let next: number;

        switch (event.key) {
            case forward:
                next = (index + 1) % controls.length;
                break;
            case backward:
                next = (index - 1 + controls.length) % controls.length;
                break;
            case 'Home':
                next = 0;
                break;
            case 'End':
                next = controls.length - 1;
                break;
            default:
                return;
        }

        event.preventDefault();
        controls[next]?.focus();
    };

    const onFocus = (event: FocusEvent<HTMLElement>) => {
        const name = controlOf(event.currentTarget, event.target)?.dataset
            .toolbarItem;

        if (name) {
            setCurrent(name);
        }
    };

    return { tabStop: current, onKeyDown, onFocus };
}
