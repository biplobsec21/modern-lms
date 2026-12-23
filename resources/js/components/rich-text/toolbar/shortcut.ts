/** A keyboard shortcut of the editor. `mod` is Command on Apple devices, Control elsewhere. */
export type Shortcut = {
    mod?: boolean;
    shift?: boolean;
    alt?: boolean;
    /** The key as it is printed on the keyboard, e.g. "B" or "8". */
    key: string;
};

function isApple(): boolean {
    return (
        typeof navigator !== 'undefined' &&
        /Mac|iPhone|iPad|iPod/i.test(navigator.platform)
    );
}

/** The shortcut as shown in a tooltip: "Ctrl+Shift+8", or "⌘⇧8" on Apple devices. */
export function shortcutText({ mod, shift, alt, key }: Shortcut): string {
    if (isApple()) {
        return `${mod ? '⌘' : ''}${alt ? '⌥' : ''}${shift ? '⇧' : ''}${key}`;
    }

    return [
        mod ? 'Ctrl' : null,
        alt ? 'Alt' : null,
        shift ? 'Shift' : null,
        key,
    ]
        .filter(Boolean)
        .join('+');
}

/** The shortcut as `aria-keyshortcuts` takes it: "Control+Shift+8". */
export function shortcutAria({ mod, shift, alt, key }: Shortcut): string {
    return [
        mod ? (isApple() ? 'Meta' : 'Control') : null,
        alt ? 'Alt' : null,
        shift ? 'Shift' : null,
        key,
    ]
        .filter(Boolean)
        .join('+');
}
