import { useEditor } from '@tiptap/react';
import {
    useEffect,
    useId,
    useImperativeHandle,
    useMemo,
    useState,
} from 'react';
import type { RefObject } from 'react';
import { EditorPlaceholder } from '@/components/rich-text/editor/editor-placeholder';
import { EditorRequests } from '@/components/rich-text/editor/editor-requests';
import { EditorSurface } from '@/components/rich-text/editor/editor-surface';
import { editorExtensions } from '@/components/rich-text/editor/extensions';
import type {
    RichTextImageOptions,
    RichTextLanguage,
} from '@/components/rich-text/editor/image-options';
import { ImageStatusStore } from '@/components/rich-text/editor/image-status-store';
import { selectPath } from '@/components/rich-text/editor/select-path';
import {
    serializeDocument,
    toStoredDocument,
} from '@/components/rich-text/editor/stored-document';
import type {
    RichTextDocument,
    RichTextImages,
} from '@/components/rich-text/types';
import { DOCUMENT_CLASS } from '@/components/rich-text/view/classes';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

/** What the page around the editor can ask of it. */
export type RichTextEditorControls = {
    /**
     * Moves the selection to the part at `path` (the indexes from the
     * document down, as an accessibility issue gives them) and puts focus
     * in the text. False when the path leads nowhere.
     */
    selectPath: (path: number[]) => boolean;
    focus: () => void;
};

export type RichTextEditorProps = {
    /** Set by `<Field>`; goes on the editable text. */
    id?: string;
    /** Set by `<Field>`; the hidden field the document is sent as. */
    name?: string;
    /** Set by `<Field>`. */
    'aria-invalid'?: boolean;
    /** Set by `<Field>` (hint and error ids). */
    'aria-describedby'?: string;
    /** The id of the element that names the text. Defaults to `<Field>`'s label. */
    labelledBy?: string;
    /** The document to start from; null for none. Read once. */
    defaultValue: RichTextDocument | null;
    /** The languages a run of text can be marked as. */
    languages: RichTextLanguage[];
    /** Limits for images and how to upload and look them up. */
    image: RichTextImageOptions;
    /** What the server already knows about the images of `defaultValue`. */
    images?: RichTextImages;
    /** Called with the document after every change; null when it is empty. */
    onChange?: (document: RichTextDocument | null) => void;
    /** Filled with ways to drive the editor from outside. */
    controls?: RefObject<RichTextEditorControls | null>;
};

const FRAME_CLASS = cn(
    // `min-w-0`: inside a grid or flex parent, a wide table or image must
    // scroll inside the editor, never widen the page (WCAG 1.4.10).
    'max-w-full min-w-0 rounded-md border border-input bg-transparent transition-[color,box-shadow]',
    'has-[.ProseMirror:focus-visible]:border-ring has-[.ProseMirror:focus-visible]:ring-[3px] has-[.ProseMirror:focus-visible]:ring-ring/50',
    'has-[.ProseMirror[aria-invalid=true]]:border-destructive',
);

const TEXT_CLASS = cn(
    DOCUMENT_CLASS,
    'max-h-[36rem] min-h-48 overflow-y-auto rounded-b-md px-3 py-2.5',
    // Parts the editor draws itself: the wrapper of a table scrolls
    // sideways, and selected cells are tinted.
    '[&_.selectedCell]:bg-accent [&_.tableWrapper]:overflow-x-auto',
);

/**
 * The rich-text editor (CRS-06, CRS-21, A11Y-05; openspec: rich-text). It
 * holds a document of the allowed parts only and mirrors it, as JSON text,
 * into a hidden form field, so it works inside a plain Inertia `<Form>`.
 * Use it inside `<Field>`, and load it through `LazyRichTextEditor`: this
 * file pulls in Tiptap and ProseMirror.
 *
 * The editable text is a multi-line text box named by the field's label.
 * The editor object is created after the first render (the page may be
 * rendered on the server first), so a placeholder is shown until then.
 */
export function RichTextEditor({
    id,
    name,
    'aria-invalid': invalid,
    'aria-describedby': describedBy,
    labelledBy,
    defaultValue,
    languages,
    image,
    images,
    onChange,
    controls,
}: RichTextEditorProps) {
    const { t } = useTranslation();
    const generatedId = useId();
    const contentId = id ?? generatedId;
    const labelId = labelledBy ?? `${contentId}-label`;
    const hintId = `${contentId}-keys`;

    // Made once: the editor is rebuilt when any of these changes identity.
    const [setup] = useState(() => {
        const requests = new EditorRequests();

        return {
            requests,
            content: defaultValue,
            images: new ImageStatusStore(images ?? {}),
            extensions: editorExtensions({
                languageCodes: languages.map(({ code }) => code.toLowerCase()),
                requests,
            }),
        };
    });
    const [value, setValue] = useState(() => serializeDocument(defaultValue));

    const attributes = useMemo(
        () => ({
            id: contentId,
            role: 'textbox',
            'aria-multiline': 'true',
            'aria-labelledby': labelId,
            'aria-describedby': describedBy
                ? `${describedBy} ${hintId}`
                : hintId,
            ...(invalid ? { 'aria-invalid': 'true' } : {}),
            // Lets `focusFirstError` find the text for the hidden field.
            ...(name ? { 'data-field-name': name } : {}),
            'data-test': 'rich-text-content',
            class: TEXT_CLASS,
        }),
        [contentId, labelId, describedBy, hintId, invalid, name],
    );
    const editorProps = useMemo(() => ({ attributes }), [attributes]);

    const editor = useEditor({
        extensions: setup.extensions,
        content: setup.content,
        // The page can be rendered on the server, where there is no editor.
        immediatelyRender: false,
        // The toolbar reads the editor's state through `useEditorState`.
        shouldRerenderOnTransaction: false,
        editorProps,
        onUpdate: ({ editor: current }) => {
            const document = toStoredDocument(current.getJSON());

            setValue(serializeDocument(document));
            onChange?.(document);
        },
    });

    const store = setup.images;
    const loadStatus = image.status;

    useEffect(() => {
        store.setLoader(loadStatus);
    }, [store, loadStatus]);

    // Asking the server about images stops when the editor leaves the page.
    useEffect(() => {
        store.start();

        return () => store.stop();
    }, [store]);

    // A label only focuses form controls by itself; the text is not one.
    useEffect(() => {
        const label = document.getElementById(labelId);

        if (!label || !editor) {
            return;
        }

        const focus = () => editor.commands.focus();

        label.addEventListener('click', focus);

        return () => label.removeEventListener('click', focus);
    }, [editor, labelId]);

    useImperativeHandle(
        controls,
        () => ({
            selectPath: (path) =>
                editor !== null &&
                !editor.isDestroyed &&
                selectPath(editor, path),
            focus: () => {
                if (editor !== null && !editor.isDestroyed) {
                    editor.commands.focus();
                }
            },
        }),
        [editor],
    );

    if (editor === null) {
        return (
            <EditorPlaceholder
                name={name}
                value={value}
                message={t('Loading the editor…')}
            />
        );
    }

    return (
        <div className={FRAME_CLASS} data-test="rich-text-editor">
            <input type="hidden" name={name} value={value} readOnly />
            <EditorSurface
                editor={editor}
                contentId={contentId}
                hintId={hintId}
                languages={languages}
                image={image}
                images={store}
                requests={setup.requests}
            />
        </div>
    );
}
