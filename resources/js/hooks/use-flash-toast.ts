import { router } from '@inertiajs/react';
import { useLayoutEffect } from 'react';
import { toast } from 'sonner';
import type { FlashToast } from '@/types/ui';

/**
 * Shows a flashed `toast` ({ type, message }) from the server as a toast.
 * Mounted once by `<Toaster />` in `app.tsx`, outside the page layouts, so it
 * works on every page (app, settings and auth layouts alike).
 *
 * A layout effect subscribes during the first commit: Inertia fires the
 * initial page's `flash` event in a microtask right after that render, before
 * a passive effect would have run, and the toast would be lost.
 */
export function useFlashToast(): void {
    useLayoutEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const data = flash?.toast as FlashToast | undefined;

            if (!data) {
                return;
            }

            toast[data.type](data.message);
        });
    }, []);
}
