import { useState } from 'react';
import { Heading } from '@/components/common/heading';
import { CancelInvitationModal } from '@/features/teams/components/cancel-invitation-modal';
import { TeamInvitationRow } from '@/features/teams/components/team-invitation-row';
import { useTranslation } from '@/hooks/use-translation';
import type { Team, TeamInvitation } from '@/types';

type TeamInvitationsListProps = {
    team: Team;
    invitations: TeamInvitation[];
    canCancelInvitation: boolean;
};

/** "Pending invitations" section with the cancel-invitation dialog. */
export function TeamInvitationsList({
    team,
    invitations,
    canCancelInvitation,
}: TeamInvitationsListProps) {
    const { t } = useTranslation();
    const [cancelOpen, setCancelOpen] = useState(false);
    const [invitationToCancel, setInvitationToCancel] =
        useState<TeamInvitation | null>(null);

    const confirmCancel = (invitation: TeamInvitation) => {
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
                            <TeamInvitationRow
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
                team={team}
                invitation={invitationToCancel}
                open={cancelOpen}
                onOpenChange={setCancelOpen}
            />
        </>
    );
}
