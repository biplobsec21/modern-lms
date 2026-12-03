import { Link, usePage } from '@inertiajs/react';
import { LayoutGrid } from 'lucide-react';
import { AppHeaderMobileMenu } from '@/components/app/app-header-mobile-menu';
import { AppHeaderNav } from '@/components/app/app-header-nav';
import { AppHeaderUserMenu } from '@/components/app/app-header-user-menu';
import { AppLogo } from '@/components/app/app-logo';
import { Breadcrumbs } from '@/components/app/breadcrumbs';
import { OrganizationSwitcher } from '@/components/app/organization-switcher';
import { useTranslation } from '@/hooks/use-translation';
import { dashboard } from '@/routes';
import type {
    BreadcrumbItem,
    NavItem,
    OrganizationMarkComponent,
} from '@/types';

type AppHeaderProps = {
    breadcrumbs?: BreadcrumbItem[];
    /** Renders an organization's logo or initials (from the organizations feature). */
    organizationMark: OrganizationMarkComponent;
};

/**
 * Top-navigation variant of the shell (the sidebar layout is the default).
 * Same tokens and density as the sidebar shell.
 */
export function AppHeader({
    breadcrumbs = [],
    organizationMark,
}: AppHeaderProps) {
    const { currentOrganization } = usePage().props;
    const { t } = useTranslation();
    const dashboardUrl = currentOrganization
        ? dashboard(currentOrganization.slug)
        : '/';

    const mainNavItems: NavItem[] = [
        {
            title: t('Dashboard'),
            href: dashboardUrl,
            icon: LayoutGrid,
        },
    ];

    return (
        <>
            <header className="border-b border-border bg-card">
                <div className="mx-auto flex min-h-12 items-center gap-2 px-4 py-2 sm:px-gutter md:max-w-7xl">
                    <AppHeaderMobileMenu items={mainNavItems} />

                    <Link
                        href={dashboardUrl}
                        prefetch
                        className="flex min-w-0 items-center gap-2 rounded-lg"
                    >
                        <AppLogo organizationMark={organizationMark} />
                    </Link>

                    <AppHeaderNav items={mainNavItems} />

                    <div className="ms-auto flex items-center gap-2">
                        <OrganizationSwitcher
                            inHeader
                            organizationMark={organizationMark}
                        />
                        <AppHeaderUserMenu />
                    </div>
                </div>
            </header>
            {breadcrumbs.length > 1 && (
                <div className="border-b border-border bg-background">
                    <div className="mx-auto flex min-h-10 w-full items-center px-4 sm:px-gutter md:max-w-7xl">
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    </div>
                </div>
            )}
        </>
    );
}
