import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type StatusTone = 'success' | 'warning' | 'danger' | 'info' | 'neutral';

const softTones: Record<StatusTone, string> = {
    success: 'bg-success-soft text-success',
    warning: 'bg-warning-soft text-warning',
    danger: 'bg-danger-soft text-danger',
    info: 'bg-info-soft text-info',
    neutral: 'bg-muted text-muted-foreground',
};

const dotTones: Record<StatusTone, string> = {
    success: 'bg-success',
    warning: 'bg-warning',
    danger: 'bg-danger',
    info: 'bg-info',
    neutral: 'bg-muted-foreground',
};

export type StatusBadgeProps = {
    tone: StatusTone;
    /** The status word. Required: status is never shown by colour alone. */
    children: ReactNode;
    /** `soft` is a tinted pill; `plain` is dot + label only (table cells). */
    variant?: 'soft' | 'plain';
    className?: string;
};

export function StatusBadge({
    tone,
    children,
    variant = 'soft',
    className,
}: StatusBadgeProps) {
    return (
        <span
            data-slot="status-badge"
            data-tone={tone}
            className={cn(
                'inline-flex w-fit shrink-0 items-center gap-1.5 text-xs font-medium whitespace-nowrap',
                variant === 'soft'
                    ? cn('rounded-full px-2 py-0.5', softTones[tone])
                    : 'text-foreground',
                className,
            )}
        >
            <span
                aria-hidden="true"
                className={cn('size-1.5 shrink-0 rounded-full', dotTones[tone])}
            />
            {children}
        </span>
    );
}
