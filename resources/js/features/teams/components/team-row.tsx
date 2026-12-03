import { Eye, LogOut, Pencil } from 'lucide-react';
import { IconButton } from '@/components/common/icon-button';
import { Badge } from '@/components/ui/badge';
import { roleLabel } from '@/lib/role-label';
import { useTranslation } from '@/hooks/use-translation';
import { edit } from '@/routes/teams';
import type { Team } from '@/types';

type TeamRowProps = {
    team: Team;
    onLeave: (team: Team) => void;
};

/** One team the user belongs to: name, role and leave/view/edit actions. */
export function TeamRow({ team, onLeave }: TeamRowProps) {
    const { t } = useTranslation();
    const canLeaveTeam = !team.isPersonal && team.role !== 'owner';

    return (
        <li
            data-test="team-row"
            className="flex items-center justify-between gap-4 rounded-lg border p-4"
        >
            <div>
                <div className="flex items-center gap-2">
                    <span className="font-medium">{team.name}</span>
                    {team.isPersonal ? (
                        <Badge variant="secondary">{t('Personal')}</Badge>
                    ) : null}
                </div>
                <span className="text-sm text-muted-foreground">
                    {roleLabel(t, team.role ?? '', team.roleLabel ?? '')}
                </span>
            </div>

            <div className="flex items-center gap-2">
                {canLeaveTeam ? (
                    <IconButton
                        icon={LogOut}
                        label={t('Leave :name', { name: team.name })}
                        data-test="team-leave-button"
                        onClick={() => onLeave(team)}
                    />
                ) : null}

                {team.role === 'member' ? (
                    <IconButton
                        icon={Eye}
                        label={t('View :name', { name: team.name })}
                        href={edit(team.slug)}
                        data-test="team-view-button"
                    />
                ) : (
                    <IconButton
                        icon={Pencil}
                        label={t('Edit :name', { name: team.name })}
                        href={edit(team.slug)}
                        data-test="team-edit-button"
                    />
                )}
            </div>
        </li>
    );
}
