import { cn } from '@/lib/utils';

const sizes = {
    sm: 'text-lg',
    md: 'text-2xl',
    lg: 'text-3xl',
} as const;

export type FigureProps = {
    /** The main, already formatted part of the number, e.g. "৳34,680". */
    value: string;
    /** Optional muted minor part shown right after it, e.g. ".05". */
    minor?: string;
    size?: keyof typeof sizes;
    /**
     * Text read by screen readers instead of `value + minor`, when the
     * visual form is not a good spoken form (e.g. "34,680.05 taka").
     */
    accessibleText?: string;
    className?: string;
};

/**
 * A large figure whose minor part (decimals) is muted. The visual pieces are
 * hidden from assistive technology and the whole value is exposed once, so a
 * screen reader reads one number instead of two fragments.
 */
export function Figure({
    value,
    minor,
    size = 'md',
    accessibleText,
    className,
}: FigureProps) {
    return (
        <span
            data-slot="figure"
            className={cn(
                'inline-block font-bold tracking-tight whitespace-nowrap text-foreground tabular-nums',
                sizes[size],
                className,
            )}
        >
            <span className="sr-only">
                {accessibleText ?? `${value}${minor ?? ''}`}
            </span>
            <span aria-hidden="true">
                {value}
                {minor ? (
                    <span className="text-muted-foreground">{minor}</span>
                ) : null}
            </span>
        </span>
    );
}
