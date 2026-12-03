import { router } from '@inertiajs/react';
import { useState } from 'react';
import InvitationController from '@/actions/App/Http/Controllers/Organizations/InvitationController';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { PendingInvitationCard } from '@/features/organizations/components/pending-invitation-card';
import { useTranslation } from '@/hooks/use-translation';
import type { DashboardInvitation } from '@/types';

type PendingInvitationsModalProps = {
    invitations: DashboardInvitation[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Lists the invitations waiting for the signed-in user to accept or decline. */
export function PendingInvitationsModal({
    invitations,
    open,
    onOpenChange,
}: PendingInvitationsModalProps) {
    const { t } = useTranslation();
    const [processingCode, setProcessingCode] = useState<string | null>(null);

    const acceptInvitation = (invitation: DashboardInvitation) => {
        router.visit(InvitationController.accept(invitation), {
            onStart: () => setProcessingCode(invitation.code),
            onFinish: () => setProcessingCode(null),
        });
    };

    const declineInvitation = (invitation: DashboardInvitation) => {
        router.visit(InvitationController.decline(invitation), {
            onStart: () => setProcessingCode(invitation.code),
            onFinish: () => setProcessingCode(null),
            onSuccess: () => {
                if (invitations.length === 1) {
                    onOpenChange(false);
                }
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent data-test="pending-invitations-modal">
                <DialogHeader>
                    <DialogTitle>{t('Pending invitations')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'Accept or decline the organizations you have been invited to join.',
                        )}
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-4">
                    {invitations.map((invitation) => (
                        <PendingInvitationCard
                            key={invitation.code}
                            invitation={invitation}
                            processing={processingCode === invitation.code}
                            onAccept={() => acceptInvitation(invitation)}
                            onDecline={() => declineInvitation(invitation)}
                        />
                    ))}
                </div>
            </DialogContent>
        </Dialog>
    );
}
