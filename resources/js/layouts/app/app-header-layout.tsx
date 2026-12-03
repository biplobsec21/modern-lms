import { AppContent } from '@/components/app/app-content';
import { AppHeader } from '@/components/app/app-header';
import { AppShell } from '@/components/app/app-shell';
import { OrganizationMark } from '@/features/organizations/components/organization-mark';
import type { AppLayoutProps } from '@/types';

/** Alternative app frame with top navigation instead of a sidebar. */
export default function AppHeaderLayout({
    children,
    breadcrumbs,
}: AppLayoutProps) {
    return (
        <AppShell variant="header">
            <AppHeader
                breadcrumbs={breadcrumbs}
                organizationMark={OrganizationMark}
            />
            <AppContent variant="header">{children}</AppContent>
        </AppShell>
    );
}
