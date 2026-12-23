import type { Editor } from '@tiptap/core';
import { EditorDialog } from '@/components/rich-text/editor/editor-dialog';
import { LinkForm } from '@/components/rich-text/editor/link-form';
import { useTranslation } from '@/hooks/use-translation';

export type LinkDialogProps = {
    editor: Editor;
    open: boolean;
    onClose: () => void;
};

/**
 * The dialog that adds, changes or removes a link (CRS-21, A11Y-13).
 * Closing it with Escape changes nothing, and focus returns into the text
 * at the same place.
 */
export function LinkDialog({ editor, open, onClose }: LinkDialogProps) {
    const { t } = useTranslation();

    return (
        <EditorDialog
            editor={editor}
            open={open}
            onClose={onClose}
            title={t('Link')}
            description={t('A web link opens in a new tab for readers.')}
            testId="rt-link-dialog"
        >
            <LinkForm editor={editor} onDone={onClose} />
        </EditorDialog>
    );
}
