import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { useTranslation } from '@/hooks/use-translation';
import { destroy as destroyLogo } from '@/routes/organization/logo';
import type { OrganizationSummary } from '@/types';

type RemoveOrganizationLogoModalProps = {
    organization: OrganizationSummary;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms removing the organization's logo (ORG-09). */
export function RemoveOrganizationLogoModal({
    organization,
    open,
    onOpenChange,
}: RemoveOrganizationLogoModalProps) {
    const { t } = useTranslation();
    const [processing, setProcessing] = useState(false);

    const removeLogo = () => {
        router.visit(destroyLogo(organization.slug), {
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
            title={t('Remove logo')}
            description={t(
                'Are you sure you want to remove the logo of :name?',
                { name: organization.name },
            )}
            cancelLabel={t('Cancel')}
            confirmLabel={t('Remove logo')}
            confirmTestId="remove-logo-confirm"
            processing={processing}
            onConfirm={removeLogo}
        />
    );
}
