/**
 * A thin line between groups of toolbar controls. It is decoration: it says
 * nothing to a screen reader and is skipped by the arrow keys.
 */
export function ToolbarDivider() {
    return <span aria-hidden="true" className="mx-0.5 h-5 w-px bg-border" />;
}
