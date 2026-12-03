import type { ComponentProps } from 'react';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

/**
 * Mobile number input: phone keypad on touch devices, left-to-right digits in
 * any page direction. The server accepts local (01XXXXXXXXX) and
 * international (+8801XXXXXXXXX) forms.
 */
export function MobileInput({
    className,
    autoComplete = 'tel',
    placeholder = '01XXXXXXXXX',
    ...props
}: Omit<ComponentProps<'input'>, 'type' | 'inputMode'>) {
    return (
        <Input
            type="tel"
            inputMode="tel"
            dir="ltr"
            autoComplete={autoComplete}
            placeholder={placeholder}
            className={cn('tabular-nums', className)}
            {...props}
        />
    );
}
