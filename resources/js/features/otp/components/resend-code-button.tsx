import type { UrlMethodPair } from '@inertiajs/core';
import { Form, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { SubmitButton } from '@/components/form/submit-button';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type ResendCodeButtonProps = {
    /** Wayfinder route that sends a new code, e.g. `resend()`. */
    action: UrlMethodPair;
    /** Seconds until a new code may be requested; 0 means now. */
    availableIn: number;
    className?: string;
};

/**
 * "Resend code" button in its own small form. It stays disabled while a
 * visible countdown runs and restarts the countdown whenever the server sends
 * fresh props (after a resend or a failed submit). Ticks are not announced;
 * a status message is announced once when a new code may be requested.
 */
export function ResendCodeButton({
    action,
    availableIn,
    className,
}: ResendCodeButtonProps) {
    const { t } = useTranslation();
    const { props } = usePage();
    const [remaining, setRemaining] = useState(availableIn);
    const [becameAvailable, setBecameAvailable] = useState(false);
    const [syncedProps, setSyncedProps] = useState(props);

    // New props from the server, even with the same `availableIn`: restart.
    if (syncedProps !== props) {
        setSyncedProps(props);
        setRemaining(availableIn);
        setBecameAvailable(false);
    }

    useEffect(() => {
        if (availableIn <= 0) {
            return;
        }

        // Counted against the clock so a throttled background tab stays right.
        const endsAt = Date.now() + availableIn * 1000;
        const timer = window.setInterval(() => {
            const left = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));

            setRemaining(left);

            if (left === 0) {
                setBecameAvailable(true);
                window.clearInterval(timer);
            }
        }, 1000);

        return () => window.clearInterval(timer);
    }, [availableIn, syncedProps]);

    const waiting = remaining > 0;

    return (
        <Form
            action={action}
            options={{ preserveScroll: true, preserveState: true }}
            className={cn('grid', className)}
        >
            {({ processing }) => (
                <>
                    <SubmitButton
                        variant="outline"
                        processing={processing}
                        disabled={waiting}
                        className="w-full"
                    >
                        {waiting
                            ? t('Resend code in :seconds s', {
                                  seconds: remaining,
                              })
                            : t('Resend code')}
                    </SubmitButton>
                    <span role="status" className="sr-only">
                        {becameAvailable && !waiting
                            ? t('You can request a new code now.')
                            : ''}
                    </span>
                </>
            )}
        </Form>
    );
}
