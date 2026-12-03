import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { useSidebar } from '@/components/ui/sidebar';

/**
 * The layout persists between pages, so close the mobile drawer after every
 * visit. Focus is released first so the route announcer can move it to the
 * main region instead of leaving it inside the closing drawer.
 */
export function useCloseMobileSidebarOnNavigate(): void {
    const { setOpenMobile } = useSidebar();

    useEffect(
        () =>
            router.on('navigate', () => {
                const active = document.activeElement;

                if (
                    active instanceof HTMLElement &&
                    active.closest('[data-mobile="true"]')
                ) {
                    active.blur();
                }

                setOpenMobile(false);
            }),
        [setOpenMobile],
    );
}
