import { SectionCard } from '@/components/data/section-card';
import { useTranslation } from '@/hooks/use-translation';

export type NothingToChangeCardProps = {
    /** The signed-in user is looking at their own account. */
    isSelf: boolean;
};

/** Explains why the edit page offers no forms for this user. */
export function NothingToChangeCard({ isSelf }: NothingToChangeCardProps) {
    const { t } = useTranslation();

    return (
        <SectionCard
            title={t('Nothing to change here')}
            description={
                isSelf
                    ? t(
                          'This is your own account. Change your details from your account settings.',
                      )
                    : t(
                          'You cannot change this user. Their role is above yours, or you do not have permission to manage users.',
                      )
            }
        />
    );
}
