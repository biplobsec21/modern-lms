import { useId } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

export type ChecklistOption = {
    value: string;
    label: string;
};

export type OptionChecklistProps = {
    /** Set by `<Field>`; goes on the group. */
    id?: string;
    /** Set by `<Field>`; lets `focusFirstError` find the group. */
    name?: string;
    /** Set by `<Field>`. */
    'aria-invalid'?: boolean;
    /** Set by `<Field>` (hint and error ids). */
    'aria-describedby'?: string;
    /** Accessible name of the group (translated). */
    label: string;
    options: ChecklistOption[];
    /** Checked option values. */
    value: string[];
    onChange: (value: string[]) => void;
    /** Shown instead of the list when there is nothing to choose (translated). */
    emptyText: string;
    /** Most options that may be checked; the rest are disabled at the limit. */
    max?: number;
};

/**
 * Choose several from a list: checkboxes in a group that scrolls when the
 * list is long. Use it inside `<Field>`; the form submits `value` itself,
 * so the checkboxes have no names. The group can take focus (not by Tab),
 * so a failed submit can land on it.
 */
export function OptionChecklist({
    id,
    name,
    'aria-invalid': ariaInvalid,
    'aria-describedby': ariaDescribedBy,
    label,
    options,
    value,
    onChange,
    emptyText,
    max = Infinity,
}: OptionChecklistProps) {
    const generatedId = useId();
    const baseId = id ?? generatedId;
    const full = value.length >= max;

    const toggle = (option: string, checked: boolean) => {
        onChange(
            checked
                ? [...value.filter((item) => item !== option), option]
                : value.filter((item) => item !== option),
        );
    };

    return (
        <fieldset
            id={baseId}
            name={name}
            tabIndex={-1}
            aria-label={label}
            aria-invalid={ariaInvalid}
            aria-describedby={ariaDescribedBy}
            className={cn(
                'max-h-56 min-w-0 overflow-y-auto rounded-md border border-input p-2.5',
                'aria-invalid:border-destructive',
            )}
        >
            {options.length === 0 ? (
                <p className="text-sm text-muted-foreground">{emptyText}</p>
            ) : (
                <ul className="grid gap-x-4 gap-y-2 sm:grid-cols-2">
                    {options.map((option) => {
                        const checkboxId = `${baseId}-${option.value}`;
                        const checked = value.includes(option.value);

                        return (
                            <li
                                key={option.value}
                                className="flex min-w-0 items-start gap-2"
                            >
                                <Checkbox
                                    id={checkboxId}
                                    checked={checked}
                                    disabled={full && !checked}
                                    onCheckedChange={(next) =>
                                        toggle(option.value, next === true)
                                    }
                                    className="mt-0.5"
                                />
                                <Label
                                    htmlFor={checkboxId}
                                    className="min-w-0 font-normal break-words"
                                >
                                    {option.label}
                                </Label>
                            </li>
                        );
                    })}
                </ul>
            )}
        </fieldset>
    );
}
