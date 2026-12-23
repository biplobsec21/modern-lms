import { router } from '@inertiajs/react';
import { useLayoutEffect } from 'react';
import { toast } from 'sonner';

/**
 * A form whose request is larger than the server accepts (a file over the
 * server's own upload limit) is answered "413" before any controller runs,
 * so no field error can come back. Without this, Inertia would open its
 * error overlay; instead the server's message is shown as a toast and the
 * form stays as the person left it (RES-09).
 *
 * Mounted once by `<Toaster />`, next to the flash toasts.
 */
export function useTooLargeToast(): void {
    useLayoutEffect(() => {
        return router.on('httpException', (event) => {
            const response = event.detail.response;

            if (response.status !== 413) {
                return;
            }

            event.preventDefault();
            toast.error(messageOf(response.data));
        });
    }, []);
}

/** The server sends `{ message }`, already in the person's language. */
function messageOf(data: unknown): string {
    let body = data;

    if (typeof body === 'string') {
        try {
            body = JSON.parse(body);
        } catch {
            body = null;
        }
    }

    if (
        typeof body === 'object' &&
        body !== null &&
        'message' in body &&
        typeof body.message === 'string' &&
        body.message !== ''
    ) {
        return body.message;
    }

    return 'The file is larger than this server accepts.';
}
