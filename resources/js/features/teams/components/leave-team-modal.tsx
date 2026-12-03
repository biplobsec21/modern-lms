import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { useTranslation } from '@/hooks/use-translation';
import { leave as leaveTeamAction } from '@/routes/teams';
import type { Team } from '@/types';

type LeaveTeamModalProps = {
    team: Team | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms leaving a team the user does not own. */
export function LeaveTeamModal({
    team,
    open,
    onOpenChange,
}: LeaveTeamModalProps) {
    const { t } = useTranslation();
    const [processing, setProcessing] = useState(false);

    const leaveTeam = () => {
        if (!team) {
            return;
        }

        router.visit(leaveTeamAction(team.slug), {
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <ConfirmDialog
            open={open}
            onOpenChange={onOpenChange}
            title={t('Leave team')}
            description={t('Are you sure you want to leave :name?', {
                name: team?.name ?? '',
            })}
            cancelLabel={t('Cancel')}
            confirmLabel={t('Leave team')}
            confirmTestId="leave-team-confirm"
            processing={processing}
            onConfirm={leaveTeam}
        />
    );
}
