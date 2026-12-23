import type { Editor } from '@tiptap/core';
import { useId, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { toLinkAddress } from '@/components/rich-text/editor/link-address';
import { Field } from '@/components/form/field';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';

export type LinkFormProps = {
    editor: Editor;
    /** Called when the link was saved or removed, or the form was left. */
    onDone: () => void;
};

/** What the link dialog is about, read from the selection when it opens. */
function readTarget(editor: Editor) {
    const editing = editor.isActive('link');
    const href: unknown = editor.getAttributes('link').href;

    return {
        /** The selection is inside a link: change or remove that link. */
        editing,
        href: editing && typeof href === 'string' ? href : '',
        /** Nothing is selected: the link's text is asked for as well. */
        needsText: !editing && editor.state.selection.empty,
    };
}

/**
 * The fields of the link dialog (CRS-21). An address must start with
 * http://, https:// or mailto:; anything else, a `javascript:` address
 * included, is refused with a field error. With nothing selected the text
 * of the link is asked for too. Nothing changes until "Save".
 */
export function LinkForm({ editor, onDone }: LinkFormProps) {
    const { t } = useTranslation();
    const id = useId();
    const [target] = useState(() => readTarget(editor));
    const [address, setAddress] = useState(target.href);
    const [text, setText] = useState('');
    const [errors, setErrors] = useState<{ address?: string; text?: string }>(
        {},
    );
    const addressRef = useRef<HTMLInputElement>(null);
    const textRef = useRef<HTMLInputElement>(null);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        // The dialog is drawn outside the page's form but is still inside
        // it for React: keep this submit from reaching that form.
        event.stopPropagation();

        const href = toLinkAddress(address);
        const label = text.trim();

        if (href === null) {
            setErrors({
                address: t(
                    'Enter an address that starts with http://, https:// or mailto:.',
                ),
            });
            addressRef.current?.focus();

            return;
        }

        if (target.needsText && label === '') {
            setErrors({ text: t('Enter the text of the link.') });
            textRef.current?.focus();

            return;
        }

        if (target.needsText) {
            editor
                .chain()
                .insertContent({
                    type: 'text',
                    text: label,
                    marks: [{ type: 'link', attrs: { href } }],
                })
                .run();
        } else {
            editor.chain().extendMarkRange('link').setLink({ href }).run();
        }

        onDone();
    };

    const remove = () => {
        editor.chain().extendMarkRange('link').unsetLink().run();
        onDone();
    };

    return (
        <form noValidate onSubmit={submit} className="grid gap-4">
            <Field
                id={`${id}-address`}
                label={t('Address')}
                error={errors.address}
                hint={t('Starts with http://, https:// or mailto:.')}
            >
                <Input
                    ref={addressRef}
                    type="url"
                    inputMode="url"
                    dir="ltr"
                    maxLength={2048}
                    autoComplete="off"
                    autoFocus
                    value={address}
                    onChange={(event) => setAddress(event.target.value)}
                    data-test="rt-link-address"
                />
            </Field>

            {target.needsText ? (
                <Field
                    id={`${id}-text`}
                    label={t('Text')}
                    error={errors.text}
                    hint={t('Words that say where the link goes.')}
                >
                    <Input
                        ref={textRef}
                        maxLength={300}
                        autoComplete="off"
                        value={text}
                        onChange={(event) => setText(event.target.value)}
                        data-test="rt-link-text"
                    />
                </Field>
            ) : null}

            <DialogFooter className="gap-2">
                {target.editing ? (
                    <Button
                        type="button"
                        variant="outline"
                        className="sm:me-auto"
                        onClick={remove}
                        data-test="rt-link-remove"
                    >
                        {t('Remove link')}
                    </Button>
                ) : null}
                <Button type="button" variant="secondary" onClick={onDone}>
                    {t('Cancel')}
                </Button>
                <Button type="submit" data-test="rt-link-save">
                    {t('Save')}
                </Button>
            </DialogFooter>
        </form>
    );
}
