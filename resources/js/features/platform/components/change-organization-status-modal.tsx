import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { ChangeOrganizationStatusForm } from '@/features/platform/components/change-organization-status-form';
import type {
    PlatformOrganization,
    PlatformStatusOption,
} from '@/features/platform/types';
import { useTranslation } from '@/hooks/use-translation';

type ChangeOrganizationStatusModalProps = {
    organization: PlatformOrganization | null;
    /** Server-translated status labels. */
    statuses: PlatformStatusOption[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Suspend, reactivate or archive an organization (ORG-01). Only the changes
 * allowed from its current status are offered; suspending and archiving need
 * a reason. The form is re-mounted each time the dialog opens.
 */
export function ChangeOrganizationStatusModal({
    organization,
    statuses,
    open,
    onOpenChange,
}: ChangeOrganizationStatusModalProps) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                {organization ? (
                    <ChangeOrganizationStatusForm
                        key={`${organization.publicId}-${String(open)}`}
                        organization={organization}
                        statuses={statuses}
                        onDone={() => onOpenChange(false)}
                    />
                ) : (
                    <DialogHeader>
                        <DialogTitle>{t('Change status')}</DialogTitle>
                    </DialogHeader>
                )}
            </DialogContent>
        </Dialog>
    );
}
