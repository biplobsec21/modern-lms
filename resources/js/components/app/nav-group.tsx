import { Link } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { useState } from 'react';
import { navIconClasses } from '@/components/app/nav-utils';
import type { GetCurrentState } from '@/components/app/nav-utils';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { cn } from '@/lib/utils';
import type { NavItem } from '@/types';

type NavGroupProps = {
    item: NavItem;
    /** Keep the group open (while the navigation is being filtered). */
    forceOpen: boolean;
    getCurrentState: GetCurrentState;
};

/**
 * An expandable sidebar entry with child links. It opens by itself when the
 * user lands on one of its pages; in the icon-only rail its button expands
 * the sidebar first.
 */
export function NavGroup({ item, forceOpen, getCurrentState }: NavGroupProps) {
    const { state, isMobile, setOpen } = useSidebar();
    const children = item.items ?? [];
    const containsCurrent = children.some(
        (child) => getCurrentState(child.href) !== undefined,
    );
    const [isOpen, setIsOpen] = useState(containsCurrent);
    const [hadCurrent, setHadCurrent] = useState(containsCurrent);

    // The layout persists between pages: open the group when the user
    // arrives on one of its pages from elsewhere.
    if (containsCurrent !== hadCurrent) {
        setHadCurrent(containsCurrent);

        if (containsCurrent) {
            setIsOpen(true);
        }
    }

    // Icon-only sidebar: children are not shown, so the button expands the
    // sidebar first.
    const isIconOnly = state === 'collapsed' && !isMobile;
    const expanded = !isIconOnly && (forceOpen || isOpen);

    return (
        <Collapsible
            asChild
            open={expanded}
            onOpenChange={(next) => {
                if (isIconOnly) {
                    setOpen(true);
                    setIsOpen(true);

                    return;
                }

                setIsOpen(next);
            }}
        >
            <SidebarMenuItem>
                <CollapsibleTrigger asChild>
                    <SidebarMenuButton
                        isActive={isIconOnly && containsCurrent}
                        tooltip={{ children: item.title }}
                        className={navIconClasses}
                    >
                        {item.icon && <item.icon aria-hidden="true" />}
                        <span className="flex-1">{item.title}</span>
                        <ChevronDown
                            aria-hidden="true"
                            className={cn(
                                'ms-auto transition-transform group-data-[collapsible=icon]:hidden',
                                expanded && 'rotate-180',
                            )}
                        />
                    </SidebarMenuButton>
                </CollapsibleTrigger>
                <CollapsibleContent>
                    <SidebarMenuSub>
                        {children.map((child) => {
                            const current = getCurrentState(child.href);

                            return (
                                <SidebarMenuSubItem key={child.title}>
                                    <SidebarMenuSubButton
                                        asChild
                                        isActive={current !== undefined}
                                        className={navIconClasses}
                                    >
                                        <Link
                                            href={child.href}
                                            prefetch
                                            aria-current={current}
                                        >
                                            {child.icon && (
                                                <child.icon aria-hidden="true" />
                                            )}
                                            <span>{child.title}</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            );
                        })}
                    </SidebarMenuSub>
                </CollapsibleContent>
            </SidebarMenuItem>
        </Collapsible>
    );
}
