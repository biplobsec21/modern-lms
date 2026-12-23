import type { Editor } from '@tiptap/core';
import { ChevronDown } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { use, useRef } from 'react';
import type { ReactNode } from 'react';
import { ToolbarContext } from '@/components/rich-text/toolbar/toolbar-context';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';

/** Runs a menu choice and remembers that one was made. */
export type ChooseFromMenu = (action: () => void) => void;

export type ToolbarMenuProps = {
    editor: Editor;
    /** Identifies the control in the toolbar; `data-test` is `rt-<name>`. */
    name: string;
    /** Accessible name of the button, also its tooltip. Pass it through `t()`. */
    label: string;
    icon?: LucideIcon;
    /** Text shown on the button, e.g. the current text style. */
    text?: string;
    /** The menu's items. Every choice goes through `choose`. */
    children: (choose: ChooseFromMenu) => ReactNode;
};

/**
 * A toolbar control that opens a menu (A11Y-05, A11Y-13). After a choice,
 * focus goes back into the text, where the choice was applied; when the
 * menu is closed with Escape, focus stays on the button as usual.
 */
export function ToolbarMenu({
    editor,
    name,
    label,
    icon: Icon,
    text,
    children,
}: ToolbarMenuProps) {
    const tabStop = use(ToolbarContext);
    const chose = useRef(false);

    const choose: ChooseFromMenu = (action) => {
        chose.current = true;
        action();
    };

    return (
        <DropdownMenu
            onOpenChange={(open) => {
                if (open) {
                    chose.current = false;
                }
            }}
        >
            <Tooltip>
                <TooltipTrigger asChild>
                    <DropdownMenuTrigger asChild>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            tabIndex={tabStop === name ? 0 : -1}
                            aria-label={label}
                            className="gap-1 px-1.5"
                            data-toolbar-item={name}
                            data-test={`rt-${name}`}
                        >
                            {Icon ? <Icon aria-hidden="true" /> : null}
                            {text ? <span>{text}</span> : null}
                            <ChevronDown
                                aria-hidden="true"
                                className="size-3 opacity-70"
                            />
                        </Button>
                    </DropdownMenuTrigger>
                </TooltipTrigger>
                <TooltipContent>{label}</TooltipContent>
            </Tooltip>
            <DropdownMenuContent
                align="start"
                onCloseAutoFocus={(event) => {
                    if (!chose.current) {
                        return;
                    }

                    chose.current = false;
                    event.preventDefault();

                    if (!editor.isDestroyed) {
                        editor.commands.focus();
                    }
                }}
            >
                {children(choose)}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
