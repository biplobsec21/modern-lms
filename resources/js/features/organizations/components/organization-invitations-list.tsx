import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Heading } from '@/components/common/heading';
import { CancelInvitationModal } from '@/features/organizations/components/cancel-invitation-modal';
import { OrganizationInvitationRow } from '@/features/organizations/components/organization-invitation-row';
import { useTranslation } from '@/hooks/use-translation';
import { resend as resendInvitation } from '@/routes/organization/invitations';
import type { OrganizationInvitation, OrganizationSummary } from '@/types';

type OrganizationInvitationsListProps = {
    organization: OrganizationSummary;
    invitations: OrganizationInvitation[];
    /** Resending needs the same permission as inviting. */
    canResendInvitation: boolean;
    canCancelInvitation: boolean;
};

/**
 * "Pending invitations" section: resend (the server enforces a cooldown and
 * answers with a toast) and the cancel-invitation dialog.
 */
export function OrganizationInvitationsList({
    organization,
    invitations,
    canResendInvitation,
    canCancelInvitation,
}: OrganizationInvitationsListProps) {
    const { t } = useTranslation();
    const [cancelOpen, setCancelOpen] = useState(false);
    const [invitationToCancel, setInvitationToCancel] =
        useState<OrganizationInvitation | null>(null);
    const [resendingId, setResendingId] = useState<string | null>(null);

    const confirmCancel = (invitation: OrganizationInvitation) => {
        setInvitationToCancel(invitation);
        setCancelOpen(true);
    };

    const resend = (invitation: OrganizationInvitation) => {
        router.visit(
            resendInvitation([organization.slug, invitation.publicId]),
            {
                preserveScroll: true,
                onStart: () => setResendingId(invitation.publicId),
                onFinish: () => setResendingId(null),
            },
        );
    };

    return (
        <>
            {invitations.length > 0 ? (
                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title={t('Pending invitations')}
                        description={t(
                            "Invitations that haven't been accepted yet",
                        )}
                    />

                    <ul className="space-y-2">
                        {invitations.map((invitation) => (
                            <OrganizationInvitationRow
                                key={invitation.publicId}
                                invitation={invitation}
                                canResend={canResendInvitation}
                                canCancel={canCancelInvitation}
                                resending={resendingId === invitation.publicId}
                                onResend={resend}
                                onCancel={confirmCancel}
                            />
                        ))}
                    </ul>
                </section>
            ) : null}

            {/* Stays mounted after the last invitation is cancelled so the
                dialog can close normally. */}
            <CancelInvitationModal
                organization={organization}
                invitation={invitationToCancel}
                open={cancelOpen}
                onOpenChange={setCancelOpen}
            />
        </>
    );
}
