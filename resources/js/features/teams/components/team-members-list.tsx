import { UserPlus } from 'lucide-react';
import { useState } from 'react';
import { Heading } from '@/components/common/heading';
import { Button } from '@/components/ui/button';
import { InviteMemberModal } from '@/features/teams/components/invite-member-modal';
import { RemoveMemberModal } from '@/features/teams/components/remove-member-modal';
import { TeamMemberRow } from '@/features/teams/components/team-member-row';
import { useTranslation } from '@/hooks/use-translation';
import type { RoleOption, Team, TeamMember, TeamPermissions } from '@/types';

type TeamMembersListProps = {
    team: Team;
    members: TeamMember[];
    permissions: TeamPermissions;
    availableRoles: RoleOption[];
};

/** "Team members" section with the invite and remove-member dialogs. */
export function TeamMembersList({
    team,
    members,
    permissions,
    availableRoles,
}: TeamMembersListProps) {
    const { t } = useTranslation();
    const [inviteOpen, setInviteOpen] = useState(false);
    const [removeOpen, setRemoveOpen] = useState(false);
    const [memberToRemove, setMemberToRemove] = useState<TeamMember | null>(
        null,
    );

    const confirmRemove = (member: TeamMember) => {
        setMemberToRemove(member);
        setRemoveOpen(true);
    };

    return (
        <section className="space-y-6">
            <div className="flex items-center justify-between">
                <Heading
                    variant="small"
                    title={t('Team members')}
                    description={
                        permissions.canCreateInvitation
                            ? t('Manage who belongs to this team')
                            : ''
                    }
                />

                {permissions.canCreateInvitation ? (
                    <Button
                        data-test="invite-member-button"
                        onClick={() => setInviteOpen(true)}
                    >
                        <UserPlus aria-hidden="true" /> {t('Invite member')}
                    </Button>
                ) : null}
            </div>

            <ul className="space-y-3">
                {members.map((member) => (
                    <TeamMemberRow
                        key={member.id}
                        team={team}
                        member={member}
                        availableRoles={availableRoles}
                        canUpdateMember={permissions.canUpdateMember}
                        canRemoveMember={permissions.canRemoveMember}
                        onRemove={confirmRemove}
                    />
                ))}
            </ul>

            {permissions.canCreateInvitation ? (
                <InviteMemberModal
                    team={team}
                    availableRoles={availableRoles}
                    open={inviteOpen}
                    onOpenChange={setInviteOpen}
                />
            ) : null}

            <RemoveMemberModal
                team={team}
                member={memberToRemove}
                open={removeOpen}
                onOpenChange={setRemoveOpen}
            />
        </section>
    );
}
