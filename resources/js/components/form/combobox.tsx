import { Check, ChevronsUpDown } from 'lucide-react';
import { useEffect, useId, useMemo, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

export type ComboboxOption = {
    value: string;
    label: string;
};

export type ComboboxProps = {
    /** Set by `<Field>`; goes on the text input so the label points at it. */
    id?: string;
    /** Set by `<Field>`; goes on the hidden input that submits the value. */
    name?: string;
    /** Set by `<Field>`. */
    'aria-invalid'?: boolean;
    /** Set by `<Field>` (hint and error ids). */
    'aria-describedby'?: string;
    options: ComboboxOption[];
    defaultValue?: string;
    /** Accessible name of the list of options (translated). */
    listLabel: string;
    /** Shown when nothing matches what was typed (translated). */
    emptyText: string;
    placeholder?: string;
    required?: boolean;
    /** `data-test` hook on the text input. */
    dataTest?: string;
};

/** Lower-cased, with underscores read as spaces ("New_York" → "new york"). */
const normalize = (text: string) => text.replaceAll('_', ' ').toLowerCase();

/**
 * A searchable select for long lists (time zones), following the ARIA
 * combobox pattern: type to filter, arrow keys to move, Enter to choose,
 * Escape to close. The chosen value is submitted through a hidden input, so
 * it works inside a plain Inertia `<Form>`. Use it inside `<Field>`.
 */
export function Combobox({
    id,
    name,
    'aria-invalid': ariaInvalid,
    'aria-describedby': ariaDescribedBy,
    options,
    defaultValue,
    listLabel,
    emptyText,
    placeholder,
    required,
    dataTest,
}: ComboboxProps) {
    const listId = useId();
    const optionId = (index: number) => `${listId}-option-${index}`;
    const listRef = useRef<HTMLUListElement>(null);

    const labelOf = (value: string | undefined) =>
        options.find((option) => option.value === value)?.label ?? '';

    const [value, setValue] = useState(defaultValue ?? '');
    const [query, setQuery] = useState(() => labelOf(defaultValue));
    const [open, setOpen] = useState(false);
    const [activeIndex, setActiveIndex] = useState(-1);

    // Until the user types, the whole list is shown with the current
    // choice highlighted.
    const selectedLabel = labelOf(value);
    const filtering = query !== selectedLabel;
    const matches = useMemo(() => {
        if (!filtering) {
            return options;
        }

        const needle = normalize(query.trim());

        return options.filter(
            (option) =>
                normalize(option.label).includes(needle) ||
                normalize(option.value).includes(needle),
        );
    }, [filtering, options, query]);

    useEffect(() => {
        if (!open || activeIndex < 0) {
            return;
        }

        listRef.current
            ?.querySelector<HTMLElement>(
                `#${CSS.escape(`${listId}-option-${activeIndex}`)}`,
            )
            ?.scrollIntoView({ block: 'nearest' });
    }, [open, activeIndex, listId]);

    const openList = () => {
        if (open) {
            return;
        }

        setOpen(true);
        setActiveIndex(
            Math.max(
                0,
                matches.findIndex((option) => option.value === value),
            ),
        );
    };

    const choose = (option: ComboboxOption) => {
        setValue(option.value);
        setQuery(option.label);
        setOpen(false);
    };

    const close = () => {
        setQuery(selectedLabel);
        setOpen(false);
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();

                if (!open) {
                    openList();
                } else {
                    setActiveIndex((index) =>
                        Math.min(index + 1, matches.length - 1),
                    );
                }

                break;
            case 'ArrowUp':
                event.preventDefault();

                if (open) {
                    setActiveIndex((index) => Math.max(index - 1, 0));
                }

                break;
            case 'Enter':
                // Choosing an option must not submit the form.
                if (open) {
                    event.preventDefault();

                    if (matches[activeIndex]) {
                        choose(matches[activeIndex]);
                    }
                }

                break;
            case 'Escape':
                if (open) {
                    event.preventDefault();
                    close();
                }

                break;
        }
    };

    const expanded = open;
    const activeOption =
        expanded && matches[activeIndex] ? optionId(activeIndex) : undefined;

    return (
        <div className="relative">
            <input type="hidden" name={name} value={value} />

            <Input
                id={id}
                type="text"
                role="combobox"
                autoComplete="off"
                aria-autocomplete="list"
                aria-expanded={expanded}
                aria-controls={listId}
                aria-activedescendant={activeOption}
                aria-invalid={ariaInvalid}
                aria-describedby={ariaDescribedBy}
                data-test={dataTest}
                placeholder={placeholder}
                required={required}
                value={query}
                className="pe-8"
                onChange={(event) => {
                    setQuery(event.target.value);
                    setOpen(true);
                    setActiveIndex(0);
                }}
                onClick={openList}
                onKeyDown={onKeyDown}
                onBlur={close}
            />
            <ChevronsUpDown
                aria-hidden="true"
                className="pointer-events-none absolute end-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
            />

            {/* Pressing inside the list (an option or its scrollbar) keeps
                focus in the input, so the list does not close. */}
            <div
                className={cn(
                    'absolute inset-x-0 top-full z-50 mt-1 rounded-md border bg-popover text-popover-foreground shadow-md',
                    !expanded && 'hidden',
                )}
                onMouseDown={(event) => event.preventDefault()}
            >
                <ul
                    ref={listRef}
                    id={listId}
                    role="listbox"
                    aria-label={listLabel}
                    className="max-h-60 overflow-y-auto p-1"
                >
                    {expanded
                        ? matches.map((option, index) => {
                              const selected = option.value === value;

                              return (
                                  <li
                                      key={option.value}
                                      id={optionId(index)}
                                      role="option"
                                      aria-selected={selected}
                                      className={cn(
                                          'flex min-h-7 cursor-default items-center justify-between gap-2 rounded-sm px-2 text-sm select-none',
                                          index === activeIndex &&
                                              'bg-accent text-accent-foreground',
                                      )}
                                      onMouseMove={() => setActiveIndex(index)}
                                      onClick={() => choose(option)}
                                  >
                                      {option.label}
                                      {selected ? (
                                          <Check
                                              aria-hidden="true"
                                              className="size-4 shrink-0"
                                          />
                                      ) : null}
                                  </li>
                              );
                          })
                        : null}
                </ul>
                {expanded && matches.length === 0 ? (
                    <p
                        role="status"
                        className="px-3 py-2 text-sm text-muted-foreground"
                    >
                        {emptyText}
                    </p>
                ) : null}
            </div>
        </div>
    );
}
