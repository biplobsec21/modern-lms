import { useState } from 'react';
import { LeaveTeamModal } from '@/features/teams/components/leave-team-modal';
import { TeamRow } from '@/features/teams/components/team-row';
import { useTranslation } from '@/hooks/use-translation';
import type { Team } from '@/types';

type TeamsListProps = {
    teams: Team[];
};

/** The user's teams, an empty state, and the leave-team dialog. */
export function TeamsList({ teams }: TeamsListProps) {
    const { t } = useTranslation();
    const [leaveOpen, setLeaveOpen] = useState(false);
    const [teamLeaving, setTeamLeaving] = useState<Team | null>(null);

    const confirmLeave = (team: Team) => {
        setTeamLeaving(team);
        setLeaveOpen(true);
    };

    return (
        <>
            {teams.length > 0 ? (
                <ul className="space-y-3">
                    {teams.map((team) => (
                        <TeamRow
                            key={team.id}
                            team={team}
                            onLeave={confirmLeave}
                        />
                    ))}
                </ul>
            ) : (
                <p className="py-8 text-center text-muted-foreground">
                    {t("You don't belong to any teams yet.")}
                </p>
            )}

            <LeaveTeamModal
                team={teamLeaving}
                open={leaveOpen}
                onOpenChange={setLeaveOpen}
            />
        </>
    );
}
