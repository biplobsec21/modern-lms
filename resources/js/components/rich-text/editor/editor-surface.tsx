import type { Editor } from '@tiptap/core';
import { EditorContent } from '@tiptap/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { RichTextEditorContext } from '@/components/rich-text/editor/editor-context';
import type { EditorRequests } from '@/components/rich-text/editor/editor-requests';
import { FormulaDialog } from '@/components/rich-text/editor/formula-dialog';
import { ImageDialog } from '@/components/rich-text/editor/image-dialog';
import type {
    RichTextImageOptions,
    RichTextLanguage,
} from '@/components/rich-text/editor/image-options';
import type { ImageStatusStore } from '@/components/rich-text/editor/image-status-store';
import { LinkDialog } from '@/components/rich-text/editor/link-dialog';
import { Toolbar } from '@/components/rich-text/toolbar/toolbar';
import { useTranslation } from '@/hooks/use-translation';

export type EditorSurfaceProps = {
    editor: Editor;
    /** The id of the editable text. */
    contentId: string;
    /** The id to give the keyboard hint, which the text is described by. */
    hintId: string;
    languages: RichTextLanguage[];
    image: RichTextImageOptions;
    images: ImageStatusStore;
    requests: EditorRequests;
};

type OpenDialog = 'link' | 'image' | 'formula';

/**
 * What the author sees of the editor: the toolbar, the text and the link,
 * image and formula dialogs (A11Y-05, A11Y-13). The dialogs are opened by
 * the toolbar, by keyboard shortcuts and by the edit button on a selected
 * image or formula; each returns focus to the text when it closes.
 */
export function EditorSurface({
    editor,
    contentId,
    hintId,
    languages,
    image,
    images,
    requests,
}: EditorSurfaceProps) {
    const { t } = useTranslation();
    const [open, setOpen] = useState<OpenDialog | null>(null);
    // Where the image or formula being changed is; null to add a new one.
    // Kept after closing, so the dialog does not change while it fades out.
    const [pos, setPos] = useState<number | null>(null);
    const toolbarRef = useRef<HTMLDivElement>(null);
    const context = useMemo(() => ({ images, requests }), [images, requests]);

    const show = (dialog: OpenDialog, at: number | null = null) => {
        setPos(at);
        setOpen(dialog);
    };

    useEffect(
        () =>
            requests.listen((request) => {
                switch (request.type) {
                    case 'toolbar':
                        toolbarRef.current
                            ?.querySelector<HTMLElement>(
                                '[data-toolbar-item][tabindex="0"]',
                            )
                            ?.focus();
                        break;
                    case 'link':
                        if (
                            editor
                                .can()
                                .setLink({ href: 'https://example.com' })
                        ) {
                            setPos(null);
                            setOpen('link');
                        }

                        break;
                    default:
                        setPos(request.pos);
                        setOpen(request.type);
                }
            }),
        [editor, requests],
    );

    const close = () => setOpen(null);

    return (
        <RichTextEditorContext value={context}>
            <Toolbar
                ref={toolbarRef}
                editor={editor}
                languages={languages}
                controls={contentId}
                onLink={() => show('link')}
                onImage={() => show('image')}
                onFormula={() => show('formula')}
            />
            <EditorContent editor={editor} />
            <p id={hintId} className="sr-only">
                {t('Press Alt+F10 to go to the toolbar.')}
            </p>

            <LinkDialog
                editor={editor}
                open={open === 'link'}
                onClose={close}
            />
            <ImageDialog
                editor={editor}
                options={image}
                images={images}
                open={open === 'image'}
                pos={pos}
                onClose={close}
            />
            <FormulaDialog
                editor={editor}
                open={open === 'formula'}
                pos={pos}
                onClose={close}
            />
        </RichTextEditorContext>
    );
}
