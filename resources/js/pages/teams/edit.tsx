import { Head } from '@inertiajs/react';
import { Heading } from '@/components/common/heading';
import { DeleteTeamSection } from '@/features/teams/components/delete-team-section';
import { TeamInvitationsList } from '@/features/teams/components/team-invitations-list';
import { TeamMembersList } from '@/features/teams/components/team-members-list';
import { TeamNameForm } from '@/features/teams/components/team-name-form';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit, index } from '@/routes/teams';
import type {
    RoleOption,
    Team,
    TeamInvitation,
    TeamMember,
    TeamPermissions,
} from '@/types';

type Props = {
    team: Team;
    members: TeamMember[];
    invitations: TeamInvitation[];
    permissions: TeamPermissions;
    availableRoles: RoleOption[];
};

export default function TeamEdit({
    team,
    members,
    invitations,
    permissions,
    availableRoles,
}: Props) {
    const { t } = useTranslation();
    const pageTitle = permissions.canUpdateTeam
        ? t('Edit :name', { name: team.name })
        : t('View :name', { name: team.name });

    return (
        <>
            <Head title={pageTitle} />

            <h1 className="sr-only">{pageTitle}</h1>

            <div className="flex flex-col space-y-10">
                {permissions.canUpdateTeam ? (
                    <TeamNameForm team={team} />
                ) : (
                    <Heading variant="small" title={team.name} />
                )}

                <TeamMembersList
                    team={team}
                    members={members}
                    permissions={permissions}
                    availableRoles={availableRoles}
                />

                <TeamInvitationsList
                    team={team}
                    invitations={invitations}
                    canCancelInvitation={permissions.canCancelInvitation}
                />

                {permissions.canDeleteTeam && !team.isPersonal ? (
                    <DeleteTeamSection team={team} />
                ) : null}
            </div>
        </>
    );
}

TeamEdit.layout = (props: {
    team: { name: string; slug: string };
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Teams'),
            href: index(),
        },
        {
            title: props.team.name,
            href: edit(props.team.slug),
        },
    ],
});
