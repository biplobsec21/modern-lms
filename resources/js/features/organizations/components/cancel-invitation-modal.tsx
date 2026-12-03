import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { useTranslation } from '@/hooks/use-translation';
import { destroy as destroyInvitation } from '@/routes/organization/invitations';
import type { OrganizationInvitation, OrganizationSummary } from '@/types';

type CancelInvitationModalProps = {
    organization: OrganizationSummary;
    invitation: OrganizationInvitation | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms cancelling a pending invitation. */
export function CancelInvitationModal({
    organization,
    invitation,
    open,
    onOpenChange,
}: CancelInvitationModalProps) {
    const { t } = useTranslation();
    const [processing, setProcessing] = useState(false);

    const cancelInvitation = () => {
        if (!invitation) {
            return;
        }

        router.visit(
            destroyInvitation([organization.slug, invitation.publicId]),
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => onOpenChange(false),
            },
        );
    };

    return (
        <ConfirmDialog
            open={open}
            onOpenChange={onOpenChange}
            title={t('Cancel invitation')}
            description={t(
                'Are you sure you want to cancel the invitation for :mobile?',
                { mobile: invitation?.mobile ?? '' },
            )}
            cancelLabel={t('Keep invitation')}
            confirmLabel={t('Cancel invitation')}
            confirmTestId="cancel-invitation-confirm"
            processing={processing}
            onConfirm={cancelInvitation}
        />
    );
}
