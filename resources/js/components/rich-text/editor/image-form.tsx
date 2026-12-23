import type { Editor } from '@tiptap/core';
import { NodeSelection } from '@tiptap/pm/state';
import { useEffect, useId, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { flushSync } from 'react-dom';
import {
    countImages,
    nodeOfType,
} from '@/components/rich-text/editor/document-facts';
import { MAX_ALTERNATIVE_TEXT } from '@/components/rich-text/editor/image-node';
import type { RichTextImageOptions } from '@/components/rich-text/editor/image-options';
import type { ImageStatusStore } from '@/components/rich-text/editor/image-status-store';
import { measureImage } from '@/components/rich-text/editor/measure-image';
import { Field } from '@/components/form/field';
import { FileInput } from '@/components/form/file-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DialogFooter } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';

export type ImageFormProps = {
    editor: Editor;
    options: RichTextImageOptions;
    images: ImageStatusStore;
    /** Where the image to change is; null to add a new one. */
    pos: number | null;
    /** Told while a file is being measured and sent. */
    onBusyChange: (busy: boolean) => void;
    /** Called when the image was added or changed, or the form was left. */
    onDone: () => void;
};

const MEGABYTE = 1024 * 1024;

/**
 * The fields of the image dialog (CRS-06, A11Y-09). An image is not added
 * or changed unless it has alternative text or is marked decorative. A new
 * file is checked in the browser for type, size and pixel dimensions before
 * it is sent, so the common refusals never leave the browser; the server
 * checks again and its reason is shown when it refuses. For an image that
 * is already in the text only the description can be changed.
 */
export function ImageForm({
    editor,
    options,
    images,
    pos,
    onBusyChange,
    onDone,
}: ImageFormProps) {
    const { t, locale } = useTranslation();
    const id = useId();
    const [current] = useState(() =>
        pos === null ? null : nodeOfType(editor, pos, ['image']),
    );
    const [file, setFile] = useState<File | null>(null);
    const [alt, setAlt] = useState(
        typeof current?.attrs.alt === 'string' ? current.attrs.alt : '',
    );
    const [decorative, setDecorative] = useState(
        current?.attrs.decorative === true,
    );
    const [errors, setErrors] = useState<{ file?: string; alt?: string }>({});
    const [busy, setBusy] = useState(false);
    const fileRef = useRef<HTMLInputElement>(null);
    const altRef = useRef<HTMLTextAreaElement>(null);
    const mounted = useRef(true);

    useEffect(() => {
        mounted.current = true;

        return () => {
            mounted.current = false;
        };
    }, []);

    const number = new Intl.NumberFormat(locale, { maximumFractionDigits: 1 });
    const size = `${number.format(options.maxBytes / MEGABYTE)} MB`;
    const pixels = number.format(options.maxDimension);

    const working = (value: boolean) => {
        setBusy(value);
        onBusyChange(value);
    };

    const refuseFile = (message: string) => {
        if (!mounted.current) {
            return;
        }

        // Rendered at once, so that the field already carries its error
        // when focus lands on it and both are announced together.
        flushSync(() => {
            working(false);
            setErrors({ file: message });
        });
        fileRef.current?.focus();
    };

    const describe = (description: string) => {
        if (pos === null) {
            return;
        }

        editor
            .chain()
            .command(({ tr }) => {
                const node = tr.doc.nodeAt(pos);

                if (!node || node.type.name !== 'image') {
                    return false;
                }

                tr.setNodeMarkup(pos, undefined, {
                    ...node.attrs,
                    alt: description,
                    decorative,
                });
                tr.setSelection(NodeSelection.create(tr.doc, pos));

                return true;
            })
            .run();
    };

    const upload = async (chosen: File, description: string) => {
        working(true);

        const measured = await measureImage(chosen);

        if (measured === null) {
            refuseFile(t('This type of file is not accepted.'));

            return;
        }

        if (
            measured.width > options.maxDimension ||
            measured.height > options.maxDimension
        ) {
            refuseFile(
                t(
                    'The image may not be larger than :max pixels on each side.',
                    {
                        max: pixels,
                    },
                ),
            );

            return;
        }

        const answer = await options.upload(chosen);

        if (!mounted.current) {
            return;
        }

        if (!answer.ok) {
            refuseFile(
                answer.message ??
                    t('The image could not be uploaded. Try again.'),
            );

            return;
        }

        images.put(answer.id, { state: answer.state, url: answer.url });
        editor
            .chain()
            .insertContent({
                type: 'image',
                attrs: {
                    file: answer.id,
                    alt: description,
                    decorative,
                    width: measured.width,
                    height: measured.height,
                },
            })
            .run();
        working(false);
        onDone();
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        // The dialog is drawn outside the page's form but is still inside
        // it for React: keep this submit from reaching that form.
        event.stopPropagation();

        if (busy) {
            return;
        }

        const description = decorative ? '' : alt.trim();

        if (!decorative && description === '') {
            setErrors({
                alt: t('Describe the image, or mark it as decorative.'),
            });
            altRef.current?.focus();

            return;
        }

        if (current !== null) {
            describe(description);
            onDone();

            return;
        }

        if (file === null) {
            refuseFile(t('Choose an image.'));
        } else if (file.type !== '' && !options.types.includes(file.type)) {
            refuseFile(
                t('Upload a file of type :types.', {
                    types: options.typesLabel,
                }),
            );
        } else if (file.size > options.maxBytes) {
            refuseFile(t('The file may not be larger than :size.', { size }));
        } else if (countImages(editor) >= options.maxCount) {
            refuseFile(
                t('A lesson can have at most :max images.', {
                    max: number.format(options.maxCount),
                }),
            );
        } else {
            setErrors({});
            void upload(file, description);
        }
    };

    return (
        <form noValidate onSubmit={submit} className="grid gap-4">
            {current === null ? (
                <Field
                    id={`${id}-file`}
                    label={t('Image')}
                    error={errors.file}
                    hint={t(
                        ':types, up to :size and :pixels pixels on each side.',
                        {
                            types: options.typesLabel,
                            size,
                            pixels,
                        },
                    )}
                >
                    <FileInput
                        ref={fileRef}
                        accept={options.types.join(',')}
                        onFileChange={(chosen) => {
                            setFile(chosen);
                            setErrors((previous) => ({ alt: previous.alt }));
                        }}
                        data-test="rt-image-file"
                    />
                </Field>
            ) : null}

            <Field
                id={`${id}-alt`}
                label={t('Alternative text')}
                error={errors.alt}
                hint={t(
                    'Say what the image shows, in at most :max characters.',
                    { max: number.format(MAX_ALTERNATIVE_TEXT) },
                )}
            >
                <Textarea
                    ref={altRef}
                    rows={2}
                    maxLength={MAX_ALTERNATIVE_TEXT}
                    disabled={decorative}
                    readOnly={busy}
                    autoFocus={current !== null}
                    value={decorative ? '' : alt}
                    onChange={(event) => setAlt(event.target.value)}
                    data-test="rt-image-alt-field"
                />
            </Field>

            <Field
                id={`${id}-decorative`}
                label={t('This image is decorative')}
                hint={t(
                    'A decorative image adds nothing to the text and is skipped by screen readers.',
                )}
                className="grid-cols-[auto_1fr] items-center gap-x-2 [&>[data-slot=checkbox]]:order-first [&>p]:col-start-2"
            >
                <Checkbox
                    checked={decorative}
                    disabled={busy}
                    onCheckedChange={(checked) => {
                        setDecorative(checked === true);
                        setErrors((previous) => ({ file: previous.file }));
                    }}
                    data-test="rt-image-decorative"
                />
            </Field>

            <DialogFooter className="items-center gap-2">
                <p
                    role="status"
                    className="text-xs text-muted-foreground sm:me-auto"
                >
                    {busy ? t('Uploading the image…') : ''}
                </p>
                <Button
                    type="button"
                    variant="secondary"
                    disabled={busy}
                    onClick={onDone}
                >
                    {t('Cancel')}
                </Button>
                {/* Not `disabled` while sending: focus would be lost. */}
                <Button
                    type="submit"
                    aria-disabled={busy || undefined}
                    aria-busy={busy || undefined}
                    className="aria-disabled:cursor-not-allowed aria-disabled:opacity-50"
                    data-test="rt-image-save"
                >
                    {busy ? <Spinner /> : null}
                    {current === null ? t('Add image') : t('Save')}
                </Button>
            </DialogFooter>
        </form>
    );
}
