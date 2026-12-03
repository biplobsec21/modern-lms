import { AppContent } from '@/components/app/app-content';
import { AppShell } from '@/components/app/app-shell';
import { AppSidebar } from '@/components/app/app-sidebar';
import { AppSidebarHeader } from '@/components/app/app-sidebar-header';
import { SupportBanner } from '@/components/app/support-banner';
import { SidebarInset } from '@/components/ui/sidebar';
import { OrganizationMark } from '@/features/organizations/components/organization-mark';
import type { AppLayoutProps } from '@/types';

/** Default app frame: sidebar, slim top bar and the main region. */
export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
    actions,
}: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <AppSidebar organizationMark={OrganizationMark} />
            <SidebarInset className="min-w-0 overflow-x-clip">
                <SupportBanner />
                <AppSidebarHeader breadcrumbs={breadcrumbs} actions={actions} />
                <AppContent variant="sidebar">{children}</AppContent>
            </SidebarInset>
        </AppShell>
    );
}
