import { useState } from 'react';
import { Heading } from '@/components/common/heading';
import { Button } from '@/components/ui/button';
import { DeleteTeamModal } from '@/features/teams/components/delete-team-modal';
import { useTranslation } from '@/hooks/use-translation';
import type { Team } from '@/types';

type DeleteTeamSectionProps = {
    team: Team;
};

/** Danger zone: warning and the button that opens the delete dialog. */
export function DeleteTeamSection({ team }: DeleteTeamSectionProps) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);

    return (
        <section className="space-y-6">
            <Heading
                variant="small"
                title={t('Delete team')}
                description={t('Permanently delete your team')}
            />
            <div className="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
                <div className="relative space-y-0.5 text-red-600 dark:text-red-100">
                    <p className="font-medium">{t('Warning')}</p>
                    <p className="text-sm">
                        {t(
                            'Please proceed with caution, this cannot be undone.',
                        )}
                    </p>
                </div>
                <Button
                    variant="destructive"
                    data-test="delete-team-button"
                    onClick={() => setOpen(true)}
                >
                    {t('Delete team')}
                </Button>
            </div>

            <DeleteTeamModal team={team} open={open} onOpenChange={setOpen} />
        </section>
    );
}
