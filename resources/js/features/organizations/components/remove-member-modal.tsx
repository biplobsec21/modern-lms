import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { useTranslation } from '@/hooks/use-translation';
import { destroy as destroyMember } from '@/routes/organization/members';
import type { OrganizationMember, OrganizationSummary } from '@/types';

type RemoveMemberModalProps = {
    organization: OrganizationSummary;
    member: OrganizationMember | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms removing a member from the organization. */
export function RemoveMemberModal({
    organization,
    member,
    open,
    onOpenChange,
}: RemoveMemberModalProps) {
    const { t } = useTranslation();
    const [processing, setProcessing] = useState(false);

    const removeMember = () => {
        if (!member) {
            return;
        }

        router.visit(destroyMember([organization.slug, member.publicId]), {
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <ConfirmDialog
            open={open}
            onOpenChange={onOpenChange}
            title={t('Remove member')}
            description={t(
                'Are you sure you want to remove :name from this organization?',
                { name: member?.name ?? '' },
            )}
            cancelLabel={t('Cancel')}
            confirmLabel={t('Remove member')}
            confirmTestId="remove-member-confirm"
            processing={processing}
            onConfirm={removeMember}
        />
    );
}
