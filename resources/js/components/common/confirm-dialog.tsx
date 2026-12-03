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
    /** Label of the destructive button that performs the action. */
    confirmLabel: string;
    onConfirm: () => void;
    processing?: boolean;
    /** `data-test` hook for the confirm button. */
    confirmTestId?: string;
};

/**
 * A yes/no dialog for a destructive action that needs no form fields (leave,
 * remove, cancel). Labels are passed in already translated.
 */
export function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    cancelLabel,
    confirmLabel,
    onConfirm,
    processing = false,
    confirmTestId,
}: ConfirmDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary">{cancelLabel}</Button>
                    </DialogClose>

                    <Button
                        variant="destructive"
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
