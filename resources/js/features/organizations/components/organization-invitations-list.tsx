import { useState } from 'react';
import { Heading } from '@/components/common/heading';
import { CancelInvitationModal } from '@/features/organizations/components/cancel-invitation-modal';
import { OrganizationInvitationRow } from '@/features/organizations/components/organization-invitation-row';
import { useTranslation } from '@/hooks/use-translation';
import type { OrganizationInvitation, OrganizationSummary } from '@/types';

type OrganizationInvitationsListProps = {
    organization: OrganizationSummary;
    invitations: OrganizationInvitation[];
    canCancelInvitation: boolean;
};

/** "Pending invitations" section with the cancel-invitation dialog. */
export function OrganizationInvitationsList({
    organization,
    invitations,
    canCancelInvitation,
}: OrganizationInvitationsListProps) {
    const { t } = useTranslation();
    const [cancelOpen, setCancelOpen] = useState(false);
    const [invitationToCancel, setInvitationToCancel] =
        useState<OrganizationInvitation | null>(null);

    const confirmCancel = (invitation: OrganizationInvitation) => {
        setInvitationToCancel(invitation);
        setCancelOpen(true);
    };

    return (
        <>
            {invitations.length > 0 ? (
                <section className="space-y-6">
                    <Heading
                        variant="small"
                        title={t('Pending invitations')}
                        description={t(
                            "Invitations that haven't been accepted yet",
                        )}
                    />

                    <ul className="space-y-3">
                        {invitations.map((invitation) => (
                            <OrganizationInvitationRow
                                key={invitation.code}
                                invitation={invitation}
                                canCancel={canCancelInvitation}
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
