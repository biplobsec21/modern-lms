import { usePage } from '@inertiajs/react';
import { AppLogoIcon } from '@/components/app/app-logo-icon';

/** Logo mark and application name, used inside the home link. */
export function AppLogo() {
    const { name } = usePage().props;

    return (
        <>
            <div className="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                <AppLogoIcon
                    aria-hidden="true"
                    className="size-5 fill-current"
                />
            </div>
            <div className="ms-0.5 grid min-w-0 flex-1 text-start">
                <span className="truncate text-base leading-tight font-semibold text-foreground">
                    {name}
                </span>
            </div>
        </>
    );
}
