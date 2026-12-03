import type { ReactNode } from 'react';
import { Figure } from '@/components/data/figure';
import type { FigureProps } from '@/components/data/figure';
import { cn } from '@/lib/utils';

export type StatCardProps = {
    /** What the figure measures, e.g. "Active students". */
    label: ReactNode;
    /** Main part of the figure (already formatted). */
    value: string;
    /** Muted minor part of the figure, e.g. ".05". */
    minor?: string;
    /** Spoken form of the figure, if `value + minor` reads badly. */
    accessibleValue?: string;
    figureSize?: FigureProps['size'];
    /** Small muted line under the figure. */
    hint?: ReactNode;
    /** Slot for a `<StatusBadge>`. */
    status?: ReactNode;
    /** Top-right slot, e.g. an icon button or a menu trigger. */
    action?: ReactNode;
    /** Decorative icon shown before the label. */
    icon?: ReactNode;
    className?: string;
};

export function StatCard({
    label,
    value,
    minor,
    accessibleValue,
    figureSize = 'md',
    hint,
    status,
    action,
    icon,
    className,
}: StatCardProps) {
    return (
        <div
            data-slot="stat-card"
            className={cn(
                'flex min-w-0 flex-col gap-2 rounded-xl border bg-card p-card text-card-foreground',
                className,
            )}
        >
            <div className="flex min-h-6 items-center justify-between gap-2">
                <div className="flex min-w-0 items-center gap-2 text-sm font-medium text-muted-foreground">
                    {icon ? (
                        <span
                            aria-hidden="true"
                            className="flex shrink-0 items-center [&_svg:not([class*='size-'])]:size-4"
                        >
                            {icon}
                        </span>
                    ) : null}
                    <span className="truncate">{label}</span>
                </div>
                {action ? (
                    <div className="-my-1 -mr-1 flex shrink-0 items-center">
                        {action}
                    </div>
                ) : null}
            </div>
            <div className="flex flex-col gap-0.5">
                <Figure
                    value={value}
                    minor={minor}
                    size={figureSize}
                    accessibleText={accessibleValue}
                />
                {hint ? (
                    <p className="text-xs text-muted-foreground">{hint}</p>
                ) : null}
            </div>
            {status ? <div className="flex pt-1">{status}</div> : null}
        </div>
    );
}
