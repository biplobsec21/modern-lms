import { Dialog, DialogContent } from '@/components/ui/dialog';
import { ModuleForm } from '@/features/course-outline/components/module-form';
import type { ModuleFormModule } from '@/features/course-outline/components/module-form';

export type ModuleDialogProps = {
    /** The course's public id. */
    courseId: string;
    /**
     * The module to rename, as the live page props hold it, or null to add
     * one.
     */
    module: ModuleFormModule | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /**
     * The control that opened the dialog. The dialog has no trigger of its
     * own, so focus is sent back there when it closes (A11Y-13).
     */
    returnFocusTo?: () => HTMLElement | null;
};

/**
 * Adds a module to a course or renames one (CRS-04): its title and summary.
 * The form is re-mounted each time the dialog opens, so it starts from what
 * is saved, with the change counter of that moment. The server answers with
 * a toast and the fresh outline.
 */
export function ModuleDialog({
    courseId,
    module,
    open,
    onOpenChange,
    returnFocusTo,
}: ModuleDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                // With the conflict notice the dialog can be taller than a
                // small or zoomed window: it scrolls then.
                className="max-h-[calc(100dvh-2rem)] overflow-y-auto"
                onCloseAutoFocus={(event) => {
                    const opener = returnFocusTo?.();

                    if (opener) {
                        event.preventDefault();
                        opener.focus();
                    }
                }}
            >
                <ModuleForm
                    key={`${String(open)}-${module?.id ?? 'new'}`}
                    courseId={courseId}
                    module={module}
                    onSaved={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}
