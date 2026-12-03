import { Head } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { Heading } from '@/components/common/heading';
import { Button } from '@/components/ui/button';
import { CreateTeamModal } from '@/features/teams/components/create-team-modal';
import { TeamsList } from '@/features/teams/components/teams-list';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index } from '@/routes/teams';
import type { Team } from '@/types';

type Props = {
    teams: Team[];
};

export default function TeamsIndex({ teams }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Teams')} />

            <h1 className="sr-only">{t('Teams')}</h1>

            <div className="flex flex-col space-y-6">
                <div className="flex items-center justify-between">
                    <Heading
                        variant="small"
                        title={t('Teams')}
                        description={t(
                            'Manage your teams and team memberships',
                        )}
                    />

                    <CreateTeamModal>
                        <Button data-test="teams-new-team-button">
                            <Plus aria-hidden="true" /> {t('New team')}
                        </Button>
                    </CreateTeamModal>
                </div>

                <TeamsList teams={teams} />
            </div>
        </>
    );
}

TeamsIndex.layout = (props: { translations?: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Teams'),
            href: index(),
        },
    ],
});
