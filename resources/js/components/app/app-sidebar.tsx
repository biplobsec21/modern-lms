import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { AppSidebarBrand } from '@/components/app/app-sidebar-brand';
import { NavMain } from '@/components/app/nav-main';
import { NavSearch } from '@/components/app/nav-search';
import { NavUser } from '@/components/app/nav-user';
import { OrganizationSwitcher } from '@/components/app/organization-switcher';
import { useAppNavSections } from '@/components/app/use-app-nav-sections';
import { useCloseMobileSidebarOnNavigate } from '@/components/app/use-close-mobile-sidebar-on-navigate';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import type { OrganizationMarkComponent } from '@/types';

type AppSidebarProps = {
    /** Renders an organization's logo or initials (from the organizations feature). */
    organizationMark: OrganizationMarkComponent;
};

/**
 * The app's sidebar: brand, organization switcher (when the user belongs to
 * more than one), search, navigation, user menu.
 */
export function AppSidebar({ organizationMark }: AppSidebarProps) {
    const { organizations } = usePage().props;
    const { isMobile, state } = useSidebar();
    const [query, setQuery] = useState('');
    const sections = useAppNavSections();

    useCloseMobileSidebarOnNavigate();

    // The search field is hidden in the icon-only sidebar, so do not keep
    // filtering by a query the user cannot see.
    const isIconOnly = !isMobile && state === 'collapsed';

    return (
        <Sidebar collapsible="icon" variant="sidebar">
            <SidebarHeader>
                <AppSidebarBrand organizationMark={organizationMark} />
                {organizations.length > 1 ? (
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <OrganizationSwitcher
                                organizationMark={organizationMark}
                            />
                        </SidebarMenuItem>
                    </SidebarMenu>
                ) : null}
                <NavSearch value={query} onChange={setQuery} />
            </SidebarHeader>

            <SidebarContent>
                <NavMain sections={sections} query={isIconOnly ? '' : query} />
            </SidebarContent>

            <SidebarFooter className="border-t border-sidebar-border">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
