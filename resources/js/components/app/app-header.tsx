import { Link, usePage } from '@inertiajs/react';
import { LayoutGrid } from 'lucide-react';
import { AppHeaderMobileMenu } from '@/components/app/app-header-mobile-menu';
import { AppHeaderNav } from '@/components/app/app-header-nav';
import { AppHeaderUserMenu } from '@/components/app/app-header-user-menu';
import { AppLogo } from '@/components/app/app-logo';
import { Breadcrumbs } from '@/components/app/breadcrumbs';
import { TeamSwitcher } from '@/components/app/team-switcher';
import type { CreateTeamDialog } from '@/components/app/team-switcher';
import { useTranslation } from '@/hooks/use-translation';
import { dashboard } from '@/routes';
import type { BreadcrumbItem, NavItem } from '@/types';

type AppHeaderProps = {
    breadcrumbs?: BreadcrumbItem[];
    /** Enables "New team" in the team switcher. */
    createTeamDialog?: CreateTeamDialog;
};

/**
 * Top-navigation variant of the shell (the sidebar layout is the default).
 * Same tokens and density as the sidebar shell.
 */
export function AppHeader({
    breadcrumbs = [],
    createTeamDialog,
}: AppHeaderProps) {
    const { currentTeam } = usePage().props;
    const { t } = useTranslation();
    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';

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
                        <AppLogo />
                    </Link>

                    <AppHeaderNav items={mainNavItems} />

                    <div className="ms-auto flex items-center gap-2">
                        <TeamSwitcher
                            inHeader
                            createTeamDialog={createTeamDialog}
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
