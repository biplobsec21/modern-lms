import { lazy, Suspense } from 'react';
import { EditorPlaceholder } from '@/components/rich-text/editor/editor-placeholder';
import { serializeDocument } from '@/components/rich-text/editor/stored-document';
import type { RichTextEditorProps } from '@/components/rich-text/rich-text-editor';
import { useTranslation } from '@/hooks/use-translation';

/** Stands in for the editor when its code cannot be downloaded. */
function EditorUnavailable({ name, defaultValue }: RichTextEditorProps) {
    const { t } = useTranslation();

    return (
        <EditorPlaceholder
            name={name}
            value={serializeDocument(defaultValue)}
            message={t('The editor could not be loaded. Reload the page.')}
            failed
        />
    );
}

// Tiptap and ProseMirror live in their own chunk, so only pages that edit
// rich text download them.
const Editor = lazy(() =>
    import('@/components/rich-text/rich-text-editor').then(
        (module) => ({ default: module.RichTextEditor }),
        () => ({ default: EditorUnavailable }),
    ),
);

/**
 * The rich-text editor, downloaded when it is first shown (CRS-21). This is
 * what a form uses, inside `<Field>`:
 *
 *     <Field name="body" label={t('Body')} error={errors.body}>
 *         <LazyRichTextEditor defaultValue={body} languages={languages}
 *             image={image} images={images} />
 *     </Field>
 *
 * Until the editor is there, a box of its size says so and keeps the form
 * field filled with the saved document.
 */
export function LazyRichTextEditor(props: RichTextEditorProps) {
    const { t } = useTranslation();

    return (
        <Suspense
            fallback={
                <EditorPlaceholder
                    name={props.name}
                    value={serializeDocument(props.defaultValue)}
                    message={t('Loading the editor…')}
                />
            }
        >
            <Editor {...props} />
        </Suspense>
    );
}
