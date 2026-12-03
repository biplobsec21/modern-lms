import type { HTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/**
 * A field error. It is announced by screen readers when it appears
 * (`role="alert"`), because a failed submit does not move focus or change the
 * page. Give it an `id` and reference that id from the control's
 * `aria-describedby`.
 */
export function InputError({
    message,
    className = '',
    ...props
}: HTMLAttributes<HTMLParagraphElement> & { message?: string }) {
    return message ? (
        <p
            role="alert"
            {...props}
            className={cn('text-xs text-danger', className)}
        >
            {message}
        </p>
    ) : null;
}
