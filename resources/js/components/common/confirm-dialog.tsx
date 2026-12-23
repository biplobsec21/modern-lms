import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

export type ConfirmDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: ReactNode;
    /** Label of the button that closes the dialog without acting. */
    cancelLabel: string;
    /** Label of the button that performs the action. */
    confirmLabel: string;
    /** Style of the confirm button: destructive unless the action is not. */
    confirmVariant?: 'destructive' | 'default';
    onConfirm: () => void;
    processing?: boolean;
    /** `data-test` hook for the confirm button. */
    confirmTestId?: string;
    /**
     * The control that opened the dialog. The dialog has no trigger of its
     * own, so focus is sent back there when it closes (A11Y-13).
     */
    returnFocusTo?: () => HTMLElement | null;
};

/**
 * A yes/no dialog for an action that needs no form fields (leave, remove,
 * cancel, reinstate). Labels are passed in already translated.
 */
export function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    cancelLabel,
    confirmLabel,
    confirmVariant = 'destructive',
    onConfirm,
    processing = false,
    confirmTestId,
    returnFocusTo,
}: ConfirmDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                onCloseAutoFocus={(event) => {
                    const opener = returnFocusTo?.();

                    if (opener) {
                        event.preventDefault();
                        opener.focus();
                    }
                }}
            >
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary">{cancelLabel}</Button>
                    </DialogClose>

                    <Button
                        variant={confirmVariant}
                        data-test={confirmTestId}
                        disabled={processing}
                        aria-busy={processing || undefined}
                        onClick={onConfirm}
                    >
                        {processing ? <Spinner /> : null}
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
