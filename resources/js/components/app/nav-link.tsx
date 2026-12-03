import { Link } from '@inertiajs/react';
import { navIconClasses } from '@/components/app/nav-utils';
import type { GetCurrentState } from '@/components/app/nav-utils';
import { SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

type NavLinkProps = {
    item: NavItem;
    getCurrentState: GetCurrentState;
};

/** A top-level sidebar link (tooltip shows the title in the icon-only rail). */
export function NavLink({ item, getCurrentState }: NavLinkProps) {
    const current = getCurrentState(item.href);

    return (
        <SidebarMenuItem>
            <SidebarMenuButton
                asChild
                isActive={current !== undefined}
                tooltip={{ children: item.title }}
                className={navIconClasses}
            >
                <Link href={item.href} prefetch aria-current={current}>
                    {item.icon && <item.icon aria-hidden="true" />}
                    <span>{item.title}</span>
                </Link>
            </SidebarMenuButton>
        </SidebarMenuItem>
    );
}
