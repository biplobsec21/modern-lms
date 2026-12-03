import { useState } from 'react';
import { AppSidebarBrand } from '@/components/app/app-sidebar-brand';
import { NavMain } from '@/components/app/nav-main';
import { NavSearch } from '@/components/app/nav-search';
import { NavUser } from '@/components/app/nav-user';
import { TeamSwitcher } from '@/components/app/team-switcher';
import type { CreateTeamDialog } from '@/components/app/team-switcher';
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

type AppSidebarProps = {
    /** Enables "New team" in the team switcher. */
    createTeamDialog?: CreateTeamDialog;
};

/** The app's sidebar: brand, team switcher, search, navigation, user menu. */
export function AppSidebar({ createTeamDialog }: AppSidebarProps) {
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
                <AppSidebarBrand />
                <SidebarMenu>
                    <SidebarMenuItem>
                        <TeamSwitcher createTeamDialog={createTeamDialog} />
                    </SidebarMenuItem>
                </SidebarMenu>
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
