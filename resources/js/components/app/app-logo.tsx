import { usePage } from '@inertiajs/react';
import { AppLogoIcon } from '@/components/app/app-logo-icon';
import type { OrganizationMarkComponent } from '@/types';

type AppLogoProps = {
    /** Shows the current organization's logo in place of the app mark. */
    organizationMark: OrganizationMarkComponent;
};

/**
 * Logo mark and application name, used inside the home link. The mark is the
 * current organization's logo when it has one, else the app mark.
 */
export function AppLogo({ organizationMark: OrganizationMark }: AppLogoProps) {
    const { name, currentOrganization } = usePage().props;
    const appMark = (
        <div className="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
            <AppLogoIcon aria-hidden="true" className="size-5 fill-current" />
        </div>
    );

    return (
        <>
            {currentOrganization ? (
                <OrganizationMark
                    organization={currentOrganization}
                    className="size-8 rounded-lg"
                    fallback={appMark}
                />
            ) : (
                appMark
            )}
            <div className="ms-0.5 grid min-w-0 flex-1 text-start">
                <span className="truncate text-base leading-tight font-semibold text-foreground">
                    {name}
                </span>
            </div>
        </>
    );
}
