import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import type { OrganizationSupportGrant } from '@/features/support/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { end } from '@/routes/organization/support-access';

type EndSupportGrantDialogProps = {
    grant: OrganizationSupportGrant | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms ending active support access before its end time (PRV-16). */
export function EndSupportGrantDialog({
    grant,
    open,
    onOpenChange,
}: EndSupportGrantDialogProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [processing, setProcessing] = useState(false);

    const confirm = () => {
        if (!grant) {
            return;
        }

        router.visit(end([organization, grant.publicId]), {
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
            title={t('End support access')}
            description={
                grant
                    ? t(
                          ':requester loses access to this organization now. Platform staff must request access again to look.',
                          { requester: grant.requester },
                      )
                    : ''
            }
            cancelLabel={t('Cancel')}
            confirmLabel={t('End access')}
            confirmTestId="end-support-grant-confirm"
            processing={processing}
            onConfirm={confirm}
        />
    );
}
