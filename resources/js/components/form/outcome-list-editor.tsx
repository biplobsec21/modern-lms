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

/**
 * The editor's wording, already translated. Numbers arrive formatted for the
 * active language. The default speaks of outcomes; a list of something else
 * (a lesson's objectives) replaces all of it.
 */
export type OutcomeListLabels = {
    /** Label of a row's input: "Outcome 2". */
    item: (number: string) => string;
    /** The add button. */
    add: string;
    /** Shown while the list is empty. */
    empty: string;
    /** Shown next to the add button once the list is full. */
    limit: (max: string) => string;
    /** Accessible names of a row's buttons. */
    moveUp: (number: string) => string;
    moveDown: (number: string) => string;
    remove: (number: string) => string;
    /** Announced after a move and after a removal. */
    moved: (position: string, total: string) => string;
    removed: (number: string) => string;
};

export type OutcomeListEditorProps = {
    value: OutcomeItem[];
    onChange: (items: OutcomeItem[]) => void;
    /** The form's validation errors; rows read `<name>.N<fieldSuffix>`. */
    errors?: Record<string, string | undefined>;
    /** Most outcomes allowed. */
    max?: number;
    /** Field name, which is also the prefix of the error keys. */
    name?: string;
    /**
     * What follows `<name>.N` in a row's input name and error key. Pass an
     * empty string for a list of plain strings, whose errors are `<name>.N`.
     */
    fieldSuffix?: string;
    /** Wording that replaces the default; what is left out keeps it. */
    labels?: Partial<OutcomeListLabels>;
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
 *
 * The same editor serves any ordered list of short statements: `labels`
 * replaces the wording and `fieldSuffix` the `.statement` part of the names.
 */
export function OutcomeListEditor({
    value,
    onChange,
    errors = {},
    max = 30,
    name = 'outcomes',
    fieldSuffix = '.statement',
    labels,
}: OutcomeListEditorProps) {
    const { t, locale } = useTranslation();
    const format = new Intl.NumberFormat(locale);
    const text: OutcomeListLabels = {
        item: (number) => t('Outcome :number', { number }),
        add: t('Add outcome'),
        empty: t('No outcomes yet.'),
        limit: (max) =>
            t('You have reached the limit of :max outcomes.', { max }),
        moveUp: (number) => t('Move outcome :number up', { number }),
        moveDown: (number) => t('Move outcome :number down', { number }),
        remove: (number) => t('Remove outcome :number', { number }),
        moved: (position, total) =>
            t('Outcome moved to position :position of :total.', {
                position,
                total,
            }),
        removed: (number) => t('Outcome :number removed.', { number }),
        ...labels,
    };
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
            text.moved(format.format(target + 1), format.format(items.length)),
        );
        onChange(items);
    };

    const remove = (index: number) => {
        const items = value.filter((_, position) => position !== index);

        focusAfterRender.current =
            items.length === 0
                ? addId
                : controlId(Math.min(index, items.length - 1), 'remove');
        setAnnouncement(text.removed(format.format(index + 1)));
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
                <p className="text-sm text-muted-foreground">{text.empty}</p>
            ) : (
                <ol className="grid gap-3">
                    {value.map((item, index) => {
                        const number = format.format(index + 1);
                        const fieldName = `${name}.${index}${fieldSuffix}`;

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
                                    name={fieldName}
                                    label={text.item(number)}
                                    error={errors[fieldName]}
                                    labelAction={
                                        <div className="flex items-center gap-0.5">
                                            <IconButton
                                                type="button"
                                                id={controlId(index, 'up')}
                                                icon={ArrowUp}
                                                label={text.moveUp(number)}
                                                disabled={index === 0}
                                                onClick={() =>
                                                    move(index, 'up')
                                                }
                                            />
                                            <IconButton
                                                type="button"
                                                id={controlId(index, 'down')}
                                                icon={ArrowDown}
                                                label={text.moveDown(number)}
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
                                                label={text.remove(number)}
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
                    {text.add}
                </Button>
                {full ? (
                    <p className="text-xs text-muted-foreground">
                        {text.limit(format.format(max))}
                    </p>
                ) : null}
            </div>

            <p role="status" className="sr-only">
                {announcement}
            </p>
        </div>
    );
}
