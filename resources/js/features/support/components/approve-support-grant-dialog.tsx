import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { formatHours } from '@/features/support/lib/format-hours';
import type { OrganizationSupportGrant } from '@/features/support/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { approve } from '@/routes/organization/support-access';

type ApproveSupportGrantDialogProps = {
    grant: OrganizationSupportGrant | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms approving a support request; access starts at once (PRV-16). */
export function ApproveSupportGrantDialog({
    grant,
    open,
    onOpenChange,
}: ApproveSupportGrantDialogProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [processing, setProcessing] = useState(false);

    const confirm = () => {
        if (!grant) {
            return;
        }

        router.visit(approve([organization, grant.publicId]), {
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
            title={t('Approve support access')}
            description={
                grant
                    ? t(
                          ':requester can see this organization read-only for :length, starting now. You can end it at any time.',
                          {
                              requester: grant.requester,
                              length: formatHours(t, grant.hours),
                          },
                      )
                    : ''
            }
            cancelLabel={t('Cancel')}
            confirmLabel={t('Approve')}
            confirmVariant="default"
            confirmTestId="approve-support-grant-confirm"
            processing={processing}
            onConfirm={confirm}
        />
    );
}
