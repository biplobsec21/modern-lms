import { router } from '@inertiajs/react';
import { useState } from 'react';
import { PendingInvitationCard } from '@/features/organizations/components/pending-invitation-card';
import { accept, decline } from '@/routes/invitations';
import type { PendingInvitation } from '@/types';

type PendingInvitationsListProps = {
    invitations: PendingInvitation[];
    /** Called after the last invitation in the list was declined. */
    onLastDeclined?: () => void;
};

/**
 * The invitations waiting for the signed-in user, each with accept and
 * decline. Accepting goes to the organization's dashboard; the server
 * answers both with a toast.
 */
export function PendingInvitationsList({
    invitations,
    onLastDeclined,
}: PendingInvitationsListProps) {
    const [processingCode, setProcessingCode] = useState<string | null>(null);

    const acceptInvitation = (invitation: PendingInvitation) => {
        router.visit(accept(invitation.code), {
            onStart: () => setProcessingCode(invitation.code),
            onFinish: () => setProcessingCode(null),
        });
    };

    const declineInvitation = (invitation: PendingInvitation) => {
        router.visit(decline(invitation.code), {
            preserveScroll: true,
            onStart: () => setProcessingCode(invitation.code),
            onFinish: () => setProcessingCode(null),
            onSuccess: () => {
                if (invitations.length === 1) {
                    onLastDeclined?.();
                }
            },
        });
    };

    return (
        <div className="grid gap-3">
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
    );
}
