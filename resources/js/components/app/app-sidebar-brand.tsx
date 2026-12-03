import { Link, usePage } from '@inertiajs/react';
import { X } from 'lucide-react';
import { AppLogo } from '@/components/app/app-logo';
import { Button } from '@/components/ui/button';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useTranslation } from '@/hooks/use-translation';
import { dashboard } from '@/routes';
import type { OrganizationMarkComponent } from '@/types';

type AppSidebarBrandProps = {
    organizationMark: OrganizationMarkComponent;
};

/** Sidebar top row: home link with the logo, and a close button in the drawer. */
export function AppSidebarBrand({ organizationMark }: AppSidebarBrandProps) {
    const { currentOrganization } = usePage().props;
    const { t } = useTranslation();
    const { isMobile, setOpenMobile } = useSidebar();
    const dashboardUrl = currentOrganization
        ? dashboard(currentOrganization.slug)
        : '/';

    return (
        <div className="flex items-center gap-1">
            <SidebarMenu className="min-w-0 flex-1">
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" asChild className="px-1.5">
                        <Link href={dashboardUrl} prefetch>
                            <AppLogo organizationMark={organizationMark} />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            {isMobile && (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="size-control shrink-0 text-muted-foreground"
                    onClick={() => setOpenMobile(false)}
                >
                    <X aria-hidden="true" />
                    <span className="sr-only">{t('Close menu')}</span>
                </Button>
            )}
        </div>
    );
}
