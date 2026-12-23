import { X } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import { addTags } from '@/lib/tags';

export type TagInputProps = {
    /** Set by `<Field>`; goes on the text input so the label points at it. */
    id?: string;
    /** Set by `<Field>`; lets `focusFirstError` find the text input. */
    name?: string;
    /** Set by `<Field>`. */
    'aria-invalid'?: boolean;
    /** Set by `<Field>` (hint and error ids). */
    'aria-describedby'?: string;
    value: string[];
    onChange: (tags: string[]) => void;
    /** Tags already in use, offered while typing. */
    suggestions: string[];
    /** Most tags allowed. */
    max: number;
    /** Most characters in one tag. */
    maxLength: number;
    /** `data-test` hook of each chip. */
    tagTestId?: string;
};

/**
 * Tags as removable chips with a text input that adds one on Enter, on a
 * comma, or when the input is left. A tag already there (ignoring case) is
 * not added twice. Use it inside `<Field>`; the form submits `value` itself.
 */
export function TagInput({
    id,
    name,
    'aria-invalid': ariaInvalid,
    'aria-describedby': ariaDescribedBy,
    value,
    onChange,
    suggestions,
    max,
    maxLength,
    tagTestId = 'tag',
}: TagInputProps) {
    const { t } = useTranslation();
    const listId = useId();
    const inputRef = useRef<HTMLInputElement>(null);
    const focusInputAfterRender = useRef(false);
    const [draft, setDraft] = useState('');
    const [announcement, setAnnouncement] = useState('');

    const full = value.length >= max;
    const chosen = new Set(value.map((tag) => tag.toLowerCase()));

    // After a chip is removed its button is gone: focus goes to the input.
    useEffect(() => {
        if (focusInputAfterRender.current) {
            focusInputAfterRender.current = false;
            inputRef.current?.focus();
        }
    });

    const commit = (text: string) => {
        const tags = addTags(value, text, max);
        const added = tags.slice(value.length);

        if (added.length > 0) {
            setAnnouncement(t('Tag :name added.', { name: added.join(', ') }));
            onChange(tags);
        } else if (text.trim() !== '') {
            setAnnouncement(t('That tag is already added.'));
        }
    };

    const changeDraft = (text: string) => {
        const lastComma = text.lastIndexOf(',');

        if (lastComma === -1) {
            setDraft(text);

            return;
        }

        // Everything before the last comma is complete; the rest is still
        // being typed.
        commit(text.slice(0, lastComma));
        setDraft(text.slice(lastComma + 1).trimStart());
    };

    const commitDraft = () => {
        if (draft.trim() !== '') {
            commit(draft);
        }

        setDraft('');
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        // Enter adds the tag instead of submitting the form. With nothing
        // typed, Enter submits as in any other field.
        if (
            event.key === 'Enter' &&
            !event.nativeEvent.isComposing &&
            draft.trim() !== ''
        ) {
            event.preventDefault();
            commitDraft();
        }
    };

    const remove = (tag: string) => {
        focusInputAfterRender.current = true;
        setAnnouncement(t('Tag :name removed.', { name: tag }));
        onChange(value.filter((item) => item !== tag));
    };

    return (
        <div data-slot="tag-input" className="grid gap-2">
            {value.length > 0 ? (
                <ul aria-label={t('Tags')} className="flex flex-wrap gap-1.5">
                    {value.map((tag) => (
                        <li
                            key={tag}
                            data-test={tagTestId}
                            className="inline-flex max-w-full items-center gap-0.5 rounded-md bg-secondary py-0.5 ps-2 pe-0.5 text-xs font-medium text-secondary-foreground"
                        >
                            <span className="min-w-0 break-words">{tag}</span>
                            <button
                                type="button"
                                onClick={() => remove(tag)}
                                aria-label={t('Remove tag :name', {
                                    name: tag,
                                })}
                                className="flex size-6 shrink-0 items-center justify-center rounded-sm text-muted-foreground hover:text-foreground"
                            >
                                <X aria-hidden="true" className="size-3.5" />
                            </button>
                        </li>
                    ))}
                </ul>
            ) : null}

            <Input
                ref={inputRef}
                id={id}
                name={name}
                type="text"
                aria-invalid={ariaInvalid}
                aria-describedby={ariaDescribedBy}
                list={listId}
                value={draft}
                onChange={(event) => changeDraft(event.target.value)}
                onKeyDown={onKeyDown}
                onBlur={commitDraft}
                // Read-only, not disabled, at the limit: the input keeps focus
                // after the last tag is added.
                readOnly={full}
                maxLength={maxLength}
                autoComplete="off"
                enterKeyHint="done"
                className="sm:max-w-xs"
            />
            <datalist id={listId}>
                {suggestions
                    .filter((tag) => !chosen.has(tag.toLowerCase()))
                    .map((tag) => (
                        <option key={tag} value={tag} />
                    ))}
            </datalist>

            <p role="status" className="sr-only">
                {announcement}
            </p>
        </div>
    );
}
