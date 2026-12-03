import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { RequestSupportForm } from '@/features/platform/components/request-support-form';
import type { PlatformOrganization } from '@/features/platform/types';
import { useTranslation } from '@/hooks/use-translation';

type RequestSupportModalProps = {
    organization: PlatformOrganization | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Asks an organization's owners for read-only support access (PRV-16). The
 * form is re-mounted each time the dialog opens.
 */
export function RequestSupportModal({
    organization,
    open,
    onOpenChange,
}: RequestSupportModalProps) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                {organization ? (
                    <RequestSupportForm
                        key={`${organization.publicId}-${String(open)}`}
                        organization={organization}
                        onDone={() => onOpenChange(false)}
                    />
                ) : (
                    <DialogHeader>
                        <DialogTitle>{t('Request support access')}</DialogTitle>
                    </DialogHeader>
                )}
            </DialogContent>
        </Dialog>
    );
}
