import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type PageHeaderProps = {
    /** Rendered as the page's single `<h1>`. Use once per page. */
    title: ReactNode;
    description?: ReactNode;
    /** Right-aligned slot for buttons; wraps under the title when narrow. */
    actions?: ReactNode;
    className?: string;
};

export function PageHeader({
    title,
    description,
    actions,
    className,
}: PageHeaderProps) {
    return (
        <div
            data-slot="page-header"
            className={cn(
                'flex flex-wrap items-start justify-between gap-x-4 gap-y-3',
                className,
            )}
        >
            <div className="flex min-w-0 flex-col gap-0.5">
                <h1 className="text-xl font-semibold tracking-tight text-foreground">
                    {title}
                </h1>
                {description ? (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                ) : null}
            </div>
            {actions ? (
                <div className="flex flex-wrap items-center gap-2">
                    {actions}
                </div>
            ) : null}
        </div>
    );
}
