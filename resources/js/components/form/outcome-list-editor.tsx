import { ArrowDown, ArrowUp, Plus, X } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { IconButton } from '@/components/common/icon-button';
import { Field } from '@/components/form/field';
import { InputError } from '@/components/form/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';

/** One learning outcome. `id` is null until the server has stored it. */
export type OutcomeItem = { id: string | null; statement: string };

export type OutcomeListEditorProps = {
    value: OutcomeItem[];
    onChange: (items: OutcomeItem[]) => void;
    /** The form's validation errors; rows read `<name>.N.statement`. */
    errors?: Record<string, string | undefined>;
    /** Most outcomes allowed. */
    max?: number;
    /** Field name, which is also the prefix of the error keys. */
    name?: string;
};

type RowAction = 'up' | 'down' | 'remove' | 'statement';

/**
 * An ordered list of learning outcomes: one text input per outcome with
 * buttons to move it up or down and to remove it, and a button to add one.
 * The order of `value` is the order that is saved. After a move, focus
 * follows the moved row, so the keyboard alone can reorder the list.
 *
 * The inputs are named `<name>.N.statement` (and `<name>.N.id` for a stored
 * outcome), which an Inertia `<Form>` reads as a list and `focusFirstError`
 * finds by error key. A form that sends `value` itself is not affected.
 */
export function OutcomeListEditor({
    value,
    onChange,
    errors = {},
    max = 30,
    name = 'outcomes',
}: OutcomeListEditorProps) {
    const { t, locale } = useTranslation();
    const format = new Intl.NumberFormat(locale);
    const baseId = useId();
    const [announcement, setAnnouncement] = useState('');
    const focusAfterRender = useRef<string | null>(null);

    const full = value.length >= max;
    const addId = `${baseId}-add`;
    const controlId = (index: number, action: RowAction) =>
        `${baseId}-${index}-${action}`;

    // Rows are keyed by position, so after a change the control to focus is
    // looked up by its new position once React has rendered it.
    useEffect(() => {
        if (focusAfterRender.current === null) {
            return;
        }

        document.getElementById(focusAfterRender.current)?.focus();
        focusAfterRender.current = null;
    });

    const update = (index: number, statement: string) => {
        onChange(
            value.map((item, position) =>
                position === index ? { ...item, statement } : item,
            ),
        );
    };

    const move = (index: number, direction: 'up' | 'down') => {
        const target = direction === 'up' ? index - 1 : index + 1;

        if (target < 0 || target >= value.length) {
            return;
        }

        const items = [...value];
        [items[index], items[target]] = [items[target], items[index]];

        // The same button on the moved row, unless the row reached an end
        // and that button is now disabled: then the opposite one.
        const atEnd = target === 0 || target === items.length - 1;
        const opposite = direction === 'up' ? 'down' : 'up';
        focusAfterRender.current = controlId(
            target,
            atEnd ? opposite : direction,
        );
        setAnnouncement(
            t('Outcome moved to position :position of :total.', {
                position: format.format(target + 1),
                total: format.format(items.length),
            }),
        );
        onChange(items);
    };

    const remove = (index: number) => {
        const items = value.filter((_, position) => position !== index);

        focusAfterRender.current =
            items.length === 0
                ? addId
                : controlId(Math.min(index, items.length - 1), 'remove');
        setAnnouncement(
            t('Outcome :number removed.', {
                number: format.format(index + 1),
            }),
        );
        onChange(items);
    };

    const add = () => {
        if (full) {
            return;
        }

        focusAfterRender.current = controlId(value.length, 'statement');
        setAnnouncement('');
        onChange([...value, { id: null, statement: '' }]);
    };

    return (
        <div data-slot="outcome-list-editor" className="grid gap-3">
            {value.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('No outcomes yet.')}
                </p>
            ) : (
                <ol className="grid gap-3">
                    {value.map((item, index) => {
                        const number = format.format(index + 1);

                        return (
                            <li key={index} data-test="outcome-row">
                                {item.id !== null ? (
                                    <input
                                        type="hidden"
                                        name={`${name}.${index}.id`}
                                        value={item.id}
                                    />
                                ) : null}
                                <Field
                                    id={controlId(index, 'statement')}
                                    name={`${name}.${index}.statement`}
                                    label={t('Outcome :number', { number })}
                                    error={errors[`${name}.${index}.statement`]}
                                    labelAction={
                                        <div className="flex items-center gap-0.5">
                                            <IconButton
                                                type="button"
                                                id={controlId(index, 'up')}
                                                icon={ArrowUp}
                                                label={t(
                                                    'Move outcome :number up',
                                                    { number },
                                                )}
                                                disabled={index === 0}
                                                onClick={() =>
                                                    move(index, 'up')
                                                }
                                            />
                                            <IconButton
                                                type="button"
                                                id={controlId(index, 'down')}
                                                icon={ArrowDown}
                                                label={t(
                                                    'Move outcome :number down',
                                                    { number },
                                                )}
                                                disabled={
                                                    index === value.length - 1
                                                }
                                                onClick={() =>
                                                    move(index, 'down')
                                                }
                                            />
                                            <IconButton
                                                type="button"
                                                id={controlId(index, 'remove')}
                                                icon={X}
                                                label={t(
                                                    'Remove outcome :number',
                                                    { number },
                                                )}
                                                onClick={() => remove(index)}
                                            />
                                        </div>
                                    }
                                >
                                    <Input
                                        type="text"
                                        value={item.statement}
                                        onChange={(event) =>
                                            update(index, event.target.value)
                                        }
                                        autoComplete="off"
                                    />
                                </Field>
                            </li>
                        );
                    })}
                </ol>
            )}

            <InputError message={errors[name]} />

            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                <Button
                    type="button"
                    id={addId}
                    variant="outline"
                    size="sm"
                    disabled={full}
                    onClick={add}
                >
                    <Plus aria-hidden="true" />
                    {t('Add outcome')}
                </Button>
                {full ? (
                    <p className="text-xs text-muted-foreground">
                        {t('You have reached the limit of :max outcomes.', {
                            max: format.format(max),
                        })}
                    </p>
                ) : null}
            </div>

            <p role="status" className="sr-only">
                {announcement}
            </p>
        </div>
    );
}
