import { Eye, EyeOff } from 'lucide-react';
import type { ComponentProps, Ref } from 'react';
import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export type PasswordInputProps = Omit<ComponentProps<'input'>, 'type'> & {
    ref?: Ref<HTMLInputElement>;
};

/**
 * Password input with a show/hide toggle. The toggle is a real, focusable
 * button with a translated name and pressed state.
 */
export function PasswordInput({
    className,
    ref,
    ...props
}: PasswordInputProps) {
    const { t } = useTranslation();
    const [visible, setVisible] = useState(false);

    return (
        <div className="relative">
            <Input
                type={visible ? 'text' : 'password'}
                className={cn('pr-9', className)}
                ref={ref}
                {...props}
            />
            <button
                type="button"
                onClick={() => setVisible((value) => !value)}
                className="absolute inset-y-0 right-0 flex items-center rounded-r-md px-2.5 text-muted-foreground hover:text-foreground"
                aria-label={t('Show password')}
                aria-pressed={visible}
                aria-controls={props.id}
            >
                {visible ? (
                    <EyeOff aria-hidden="true" className="size-4" />
                ) : (
                    <Eye aria-hidden="true" className="size-4" />
                )}
            </button>
        </div>
    );
}
