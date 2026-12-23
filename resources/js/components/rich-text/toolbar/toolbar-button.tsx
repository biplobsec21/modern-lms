import type { LucideIcon } from 'lucide-react';
import { use } from 'react';
import {
    shortcutAria,
    shortcutText,
} from '@/components/rich-text/toolbar/shortcut';
import type { Shortcut } from '@/components/rich-text/toolbar/shortcut';
import { ToolbarContext } from '@/components/rich-text/toolbar/toolbar-context';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

export type ToolbarButtonProps = {
    /** Identifies the control in the toolbar; `data-test` is `rt-<name>`. */
    name: string;
    /** Accessible name, also shown as the tooltip. Pass it through `t()`. */
    label: string;
    icon: LucideIcon;
    /** Shown in the tooltip after the label. */
    shortcut?: Shortcut;
    /** Whether a toggle is on. Leave out for a control that is not a toggle. */
    pressed?: boolean;
    /** The control does not apply where the cursor is. */
    disabled?: boolean;
    onActivate: () => void;
};

/**
 * One button of the editor's toolbar (A11Y-05): a real button with a name,
 * `aria-pressed` when it is a toggle, and its keyboard shortcut in the
 * tooltip. A control that does not apply is marked `aria-disabled` and does
 * nothing, but stays reachable with the arrow keys, so a screen reader user
 * can still find out that it exists. Clicking with the mouse leaves the
 * selection in the text where it was.
 */
export function ToolbarButton({
    name,
    label,
    icon: Icon,
    shortcut,
    pressed,
    disabled = false,
    onActivate,
}: ToolbarButtonProps) {
    const tabStop = use(ToolbarContext);

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    tabIndex={tabStop === name ? 0 : -1}
                    aria-pressed={pressed}
                    aria-disabled={disabled || undefined}
                    aria-keyshortcuts={
                        shortcut ? shortcutAria(shortcut) : undefined
                    }
                    className={cn(
                        'aria-disabled:cursor-not-allowed aria-disabled:opacity-50',
                        pressed && 'bg-accent text-accent-foreground',
                    )}
                    data-toolbar-item={name}
                    data-test={`rt-${name}`}
                    onMouseDown={(event) => event.preventDefault()}
                    onClick={() => {
                        if (!disabled) {
                            onActivate();
                        }
                    }}
                >
                    <Icon aria-hidden="true" />
                    <span className="sr-only">{label}</span>
                </Button>
            </TooltipTrigger>
            <TooltipContent>
                {shortcut ? `${label} (${shortcutText(shortcut)})` : label}
            </TooltipContent>
        </Tooltip>
    );
}
