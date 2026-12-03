import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { useTranslation } from '@/hooks/use-translation';
import { destroy as destroyMember } from '@/routes/teams/members';
import type { Team, TeamMember } from '@/types';

type RemoveMemberModalProps = {
    team: Team;
    member: TeamMember | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms removing a member from the team. */
export function RemoveMemberModal({
    team,
    member,
    open,
    onOpenChange,
}: RemoveMemberModalProps) {
    const { t } = useTranslation();
    const [processing, setProcessing] = useState(false);

    const removeMember = () => {
        if (!member) {
            return;
        }

        router.visit(destroyMember([team.slug, member.id]), {
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <ConfirmDialog
            open={open}
            onOpenChange={onOpenChange}
            title={t('Remove team member')}
            description={t(
                'Are you sure you want to remove :name from this team?',
                { name: member?.name ?? '' },
            )}
            cancelLabel={t('Cancel')}
            confirmLabel={t('Remove member')}
            confirmTestId="remove-member-confirm"
            processing={processing}
            onConfirm={removeMember}
        />
    );
}
