import { useId } from 'react';
import { Field } from '@/components/form/field';
import { InputError } from '@/components/form/input-error';
import { Input } from '@/components/ui/input';
import { splitDuration } from '@/features/courses/lib/duration';
import { useTranslation } from '@/hooks/use-translation';

export type DurationFieldsProps = {
    /** The saved duration in minutes, or null for none. */
    defaultMinutes: number | null;
    /** Validation message for the duration as a whole. */
    error?: string;
};

/**
 * The estimated duration as hours and minutes. The inputs are named
 * `duration_hours` and `duration_mins`; the form joins them into
 * `duration_minutes` (see `joinDuration`). Both may be left empty.
 */
export function DurationFields({ defaultMinutes, error }: DurationFieldsProps) {
    const { t } = useTranslation();
    const errorId = useId();
    const saved = splitDuration(defaultMinutes);
    const describedBy = error ? errorId : undefined;
    const invalid = error ? true : undefined;

    return (
        <fieldset className="grid min-w-0 gap-1.5">
            <legend className="mb-1.5 text-sm leading-snug font-medium">
                {t('Estimated duration')}
            </legend>

            <div className="grid max-w-xs grid-cols-2 gap-3">
                <Field
                    name="duration_hours"
                    label={t('Hours')}
                    describedBy={describedBy}
                >
                    <Input
                        type="number"
                        inputMode="numeric"
                        min={0}
                        max={10000}
                        step={1}
                        defaultValue={saved.hours}
                        aria-invalid={invalid}
                    />
                </Field>
                <Field
                    name="duration_mins"
                    label={t('Minutes')}
                    describedBy={describedBy}
                >
                    <Input
                        type="number"
                        inputMode="numeric"
                        min={0}
                        max={59}
                        step={1}
                        defaultValue={saved.minutes}
                        aria-invalid={invalid}
                    />
                </Field>
            </div>

            <InputError id={errorId} message={error} />
        </fieldset>
    );
}
