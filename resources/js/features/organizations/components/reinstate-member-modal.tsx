import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { useTranslation } from '@/hooks/use-translation';
import { reinstate as reinstateMember } from '@/routes/organization/members';
import type { OrganizationMember, OrganizationSummary } from '@/types';

type ReinstateMemberModalProps = {
    organization: OrganizationSummary;
    member: OrganizationMember | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms reinstating a suspended member. */
export function ReinstateMemberModal({
    organization,
    member,
    open,
    onOpenChange,
}: ReinstateMemberModalProps) {
    const { t } = useTranslation();
    const [processing, setProcessing] = useState(false);

    const reinstate = () => {
        if (!member) {
            return;
        }

        router.visit(reinstateMember([organization.slug, member.publicId]), {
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
            title={t('Reinstate member')}
            description={t(
                ':name will regain access to this organization with the roles they held.',
                { name: member?.name ?? '' },
            )}
            cancelLabel={t('Cancel')}
            confirmLabel={t('Reinstate member')}
            confirmVariant="default"
            confirmTestId="reinstate-member-confirm"
            processing={processing}
            onConfirm={reinstate}
        />
    );
}
