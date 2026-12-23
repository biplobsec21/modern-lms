import type { Editor } from '@tiptap/core';
import type { ReactNode } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export type EditorDialogProps = {
    editor: Editor;
    open: boolean;
    /** Called when the dialog asks to close (Escape, the close button). */
    onClose: () => void;
    title: string;
    description: string;
    /** `data-test` hook of the dialog. */
    testId: string;
    /** Keeps the dialog open, e.g. while a file is being sent. */
    busy?: boolean;
    /** Rendered only while the dialog is open, so it starts fresh each time. */
    children: ReactNode;
};

/**
 * The frame of the editor's dialogs (link, image, formula). The dialog has
 * no trigger of its own to return to: when it closes, by any way, focus
 * goes back into the text, where the selection is as it was left (A11Y-13).
 */
export function EditorDialog({
    editor,
    open,
    onClose,
    title,
    description,
    testId,
    busy = false,
    children,
}: EditorDialogProps) {
    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next && !busy) {
                    onClose();
                }
            }}
        >
            <DialogContent
                data-test={testId}
                onCloseAutoFocus={(event) => {
                    event.preventDefault();

                    if (!editor.isDestroyed) {
                        editor.commands.focus();
                    }
                }}
            >
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                {children}
            </DialogContent>
        </Dialog>
    );
}
