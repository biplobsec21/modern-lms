import { useState } from 'react';
import type { ChangeEvent, ComponentProps } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export type FileInputProps = Omit<ComponentProps<'input'>, 'type'> & {
    /** Called with the chosen file, or null when the choice is cleared. */
    onFileChange?: (file: File | null) => void;
};

/**
 * A native file input styled like the other controls: a "Choose file" chip
 * and the chosen file's name, both translated (the browser's own button text
 * follows the browser's language, not the user's). The real input stays in
 * the accessibility tree and takes `id`, `name` and `aria-*` from `<Field>`.
 */
export function FileInput({
    className,
    onChange,
    onFileChange,
    ...props
}: FileInputProps) {
    const { t } = useTranslation();
    const [fileName, setFileName] = useState<string | null>(null);

    const handleChange = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.currentTarget.files?.[0] ?? null;

        setFileName(file?.name ?? null);
        onFileChange?.(file);
        onChange?.(event);
    };

    return (
        <label
            data-slot="file-input"
            className={cn(
                'flex h-control w-full min-w-0 cursor-pointer items-center gap-2 rounded-md border border-input bg-card ps-1 pe-2.5 text-sm transition-[color,box-shadow]',
                'has-focus-visible:border-ring has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50',
                'has-aria-invalid:border-destructive has-aria-invalid:ring-destructive/20 dark:has-aria-invalid:ring-destructive/40',
                'has-disabled:cursor-not-allowed has-disabled:opacity-50',
                className,
            )}
        >
            <input
                {...props}
                type="file"
                className="sr-only"
                onChange={handleChange}
            />
            <span
                aria-hidden="true"
                className="inline-flex h-6 shrink-0 items-center rounded-sm bg-secondary px-2 text-xs font-medium text-secondary-foreground"
            >
                {t('Choose file')}
            </span>
            <span
                aria-hidden="true"
                className={cn(
                    'min-w-0 truncate',
                    fileName ? 'text-foreground' : 'text-muted-foreground',
                )}
            >
                {fileName ?? t('No file chosen')}
            </span>
        </label>
    );
}
