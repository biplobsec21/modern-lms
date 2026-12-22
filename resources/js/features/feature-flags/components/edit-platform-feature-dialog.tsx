import type { RefObject } from 'react';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { EditPlatformFeatureForm } from '@/features/feature-flags/components/edit-platform-feature-form';
import type { PlatformFeatureRow } from '@/features/feature-flags/types';
import { useTranslation } from '@/hooks/use-translation';

type EditPlatformFeatureDialogProps = {
    feature: PlatformFeatureRow | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** The button that opened the dialog; focus returns to it on close. */
    returnFocusRef: RefObject<HTMLElement | null>;
};

/**
 * Edits the platform default and lock of one optional module (ORG-11). The
 * form is re-mounted each time the dialog opens.
 */
export function EditPlatformFeatureDialog({
    feature,
    open,
    onOpenChange,
    returnFocusRef,
}: EditPlatformFeatureDialogProps) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {/* The dialog has no trigger of its own, so it cannot find the
                row's Edit button: focus is sent back to it here. */}
            <DialogContent
                onCloseAutoFocus={(event) => {
                    event.preventDefault();
                    returnFocusRef.current?.focus();
                }}
            >
                {feature ? (
                    <EditPlatformFeatureForm
                        key={`${feature.key}-${String(open)}`}
                        feature={feature}
                        onDone={() => onOpenChange(false)}
                    />
                ) : (
                    <DialogHeader>
                        <DialogTitle>{t('Edit')}</DialogTitle>
                    </DialogHeader>
                )}
            </DialogContent>
        </Dialog>
    );
}
