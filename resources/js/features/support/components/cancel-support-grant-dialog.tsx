import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import type { StaffSupportGrant } from '@/features/support/types';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/platform/support';

type CancelSupportGrantDialogProps = {
    grant: StaffSupportGrant | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Confirms withdrawing a pending request or giving up active access
 * (PRV-16). Either way the grant is closed for good.
 */
export function CancelSupportGrantDialog({
    grant,
    open,
    onOpenChange,
}: CancelSupportGrantDialogProps) {
    const { t } = useTranslation();
    const [processing, setProcessing] = useState(false);
    const isActive = grant?.state === 'active';

    const confirm = () => {
        if (!grant) {
            return;
        }

        router.visit(destroy(grant.publicId), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <ConfirmDialog
            open={open}
            onOpenChange={onOpenChange}
            title={isActive ? t('Give up access') : t('Cancel request')}
            description={
                grant
                    ? isActive
                        ? t(
                              'Your read-only access to :organization ends now. To look again you must send a new request.',
                              { organization: grant.organization.name },
                          )
                        : t(
                              'Your request for access to :organization is withdrawn. The owners can no longer approve it.',
                              { organization: grant.organization.name },
                          )
                    : ''
            }
            cancelLabel={t('Keep it')}
            confirmLabel={isActive ? t('Give up access') : t('Cancel request')}
            confirmTestId="cancel-support-grant-confirm"
            processing={processing}
            onConfirm={confirm}
        />
    );
}
