import { Slot } from '@radix-ui/react-slot';
import { useId } from 'react';
import type { ReactElement, ReactNode } from 'react';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { InputError } from '@/components/form/input-error';

export type FieldProps = {
    /** Visible label. Required: a placeholder is not a label. */
    label: ReactNode;
    /** Id of the control. Defaults to `name`, or a generated id. */
    id?: string;
    /** Form field name, passed to the control. */
    name?: string;
    /** Validation message for this field, usually `errors.<name>`. */
    error?: string;
    /** Help text shown under the control and announced with it. */
    hint?: ReactNode;
    /** Something to show at the end of the label row, e.g. "Forgot password?". */
    labelAction?: ReactNode;
    /** Ids of other elements that describe the control (e.g. a requirements list). */
    describedBy?: string;
    className?: string;
    /** Exactly one control element (Input, PasswordInput, SelectTrigger wrapper...). */
    children: ReactElement;
};

/**
 * One labelled form field: label, control, hint and error, with the
 * accessibility wiring done once. The child control receives `id`, `name`,
 * `aria-invalid` and `aria-describedby`, so pages never wire those by hand.
 *
 *     <Field name="mobile" label={t('Mobile number')} error={errors.mobile}>
 *         <MobileInput required />
 *     </Field>
 */
export function Field({
    label,
    id,
    name,
    error,
    hint,
    labelAction,
    describedBy,
    className,
    children,
}: FieldProps) {
    const generatedId = useId();
    const controlId = id ?? name ?? generatedId;
    // For a control that is not a form element (the rich-text editor): it
    // cannot be named through `htmlFor`, so it points here with
    // `aria-labelledby`.
    const labelId = `${controlId}-label`;
    const hintId = hint ? `${controlId}-hint` : undefined;
    const errorId = error ? `${controlId}-error` : undefined;
    const ariaDescribedBy =
        [describedBy, hintId, errorId].filter(Boolean).join(' ') || undefined;

    return (
        <div
            data-slot="field"
            data-invalid={error ? true : undefined}
            className={cn('grid gap-1.5', className)}
        >
            {labelAction ? (
                <div className="flex items-center justify-between gap-2">
                    <Label id={labelId} htmlFor={controlId}>
                        {label}
                    </Label>
                    {labelAction}
                </div>
            ) : (
                <Label id={labelId} htmlFor={controlId}>
                    {label}
                </Label>
            )}

            <Slot
                id={controlId}
                {...(name ? { name } : {})}
                aria-invalid={error ? true : undefined}
                aria-describedby={ariaDescribedBy}
            >
                {children}
            </Slot>

            {hint ? (
                <p id={hintId} className="text-xs text-muted-foreground">
                    {hint}
                </p>
            ) : null}

            <InputError id={errorId} message={error} />
        </div>
    );
}
