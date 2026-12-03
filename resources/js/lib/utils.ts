import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';

/*
 * The density tokens in resources/css/app.css add named spacing values
 * (`h-control`, `p-card`, …). tailwind-merge must know them, otherwise a
 * caller's `h-9` would not replace a component's `h-control`.
 */
const twMerge = extendTailwindMerge({
    extend: {
        theme: {
            spacing: [
                'control',
                'control-sm',
                'control-lg',
                'row',
                'card',
                'gutter',
            ],
        },
    },
});

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
    return typeof url === 'string' ? url : url.url;
}
