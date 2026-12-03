import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

/**
 * Submit button that shows a spinner and blocks double submits while the
 * form is processing.
 */
export function SubmitButton({
    processing = false,
    disabled,
    children,
    ...props
}: Omit<ComponentProps<typeof Button>, 'type'> & { processing?: boolean }) {
    return (
        <Button
            type="submit"
            disabled={processing || disabled}
            aria-busy={processing || undefined}
            {...props}
        >
            {processing ? <Spinner /> : null}
            {children}
        </Button>
    );
}
