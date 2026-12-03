import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';

export type IconButtonProps = Omit<
    ComponentProps<typeof Button>,
    'children' | 'asChild'
> & {
    /** Accessible name, also shown as the tooltip. Pass it through `t()`. */
    label: string;
    icon: LucideIcon;
    /** Render as an Inertia link instead of a button. */
    href?: NonNullable<InertiaLinkProps['href']>;
};

/**
 * Icon-only action with a tooltip. The label is the control's accessible
 * name (screen-reader text), so it is never announced as an unnamed button.
 */
export function IconButton({
    label,
    icon: Icon,
    href,
    variant = 'ghost',
    size = 'sm',
    ...props
}: IconButtonProps) {
    const content = (
        <>
            <Icon aria-hidden="true" className="size-4" />
            <span className="sr-only">{label}</span>
        </>
    );

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                {href ? (
                    <Button variant={variant} size={size} asChild {...props}>
                        <Link href={href}>{content}</Link>
                    </Button>
                ) : (
                    <Button variant={variant} size={size} {...props}>
                        {content}
                    </Button>
                )}
            </TooltipTrigger>
            <TooltipContent>{label}</TooltipContent>
        </Tooltip>
    );
}
