import type { Editor } from '@tiptap/core';
import { EditorDialog } from '@/components/rich-text/editor/editor-dialog';
import { FormulaForm } from '@/components/rich-text/editor/formula-form';
import { useTranslation } from '@/hooks/use-translation';

export type FormulaDialogProps = {
    editor: Editor;
    open: boolean;
    /** Where the formula to change is; null to add a new one. */
    pos: number | null;
    onClose: () => void;
};

/**
 * The dialog that adds a formula to the text or changes one (CRS-21,
 * A11Y-13). Focus returns into the text when it closes.
 */
export function FormulaDialog({
    editor,
    open,
    pos,
    onClose,
}: FormulaDialogProps) {
    const { t } = useTranslation();

    return (
        <EditorDialog
            editor={editor}
            open={open}
            onClose={onClose}
            title={pos === null ? t('Add formula') : t('Edit formula')}
            description={t(
                'Write the formula in LaTeX. Readers get it as mathematics that a screen reader can read.',
            )}
            testId="rt-formula-dialog"
        >
            <FormulaForm editor={editor} pos={pos} onDone={onClose} />
        </EditorDialog>
    );
}
