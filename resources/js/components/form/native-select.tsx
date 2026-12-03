import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

/**
 * A native `<select>` styled like `Input`, for filters that need an empty
 * "any" choice and must submit with a plain form. Use it inside `<Field>`.
 */
export function NativeSelect({
    className,
    ...props
}: ComponentProps<'select'>) {
    return (
        <select
            data-slot="native-select"
            className={cn(
                'flex h-control w-full min-w-0 rounded-md border border-input bg-transparent px-2 py-1 text-sm transition-[color,box-shadow] disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50',
                'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                'aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40',
                '[&>option]:bg-popover [&>option]:text-popover-foreground',
                className,
            )}
            {...props}
        />
    );
}
