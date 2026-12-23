import type { Editor } from '@tiptap/core';
import { useState } from 'react';
import { EditorDialog } from '@/components/rich-text/editor/editor-dialog';
import { ImageForm } from '@/components/rich-text/editor/image-form';
import type { RichTextImageOptions } from '@/components/rich-text/editor/image-options';
import type { ImageStatusStore } from '@/components/rich-text/editor/image-status-store';
import { useTranslation } from '@/hooks/use-translation';

export type ImageDialogProps = {
    editor: Editor;
    options: RichTextImageOptions;
    images: ImageStatusStore;
    open: boolean;
    /** Where the image to change is; null to add a new one. */
    pos: number | null;
    onClose: () => void;
};

/**
 * The dialog that adds an image to the text or changes the description of
 * one (CRS-06, A11Y-09, A11Y-13). It stays open while a file is being sent.
 */
export function ImageDialog({
    editor,
    options,
    images,
    open,
    pos,
    onClose,
}: ImageDialogProps) {
    const { t } = useTranslation();
    const [busy, setBusy] = useState(false);

    return (
        <EditorDialog
            editor={editor}
            open={open}
            onClose={onClose}
            busy={busy}
            title={pos === null ? t('Add image') : t('Edit image description')}
            description={t(
                'Alternative text is read out to people who cannot see the image.',
            )}
            testId="rt-image-dialog"
        >
            <ImageForm
                editor={editor}
                options={options}
                images={images}
                pos={pos}
                onBusyChange={setBusy}
                onDone={onClose}
            />
        </EditorDialog>
    );
}
