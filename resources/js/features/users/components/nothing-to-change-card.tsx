import { SectionCard } from '@/components/data/section-card';
import { useTranslation } from '@/hooks/use-translation';

export type NothingToChangeCardProps = {
    /** The signed-in user is looking at their own account. */
    isSelf: boolean;
    /** The user's membership is suspended: nothing changes until reinstated. */
    suspended?: boolean;
};

/** Explains why the edit page offers no forms for this user. */
export function NothingToChangeCard({
    isSelf,
    suspended = false,
}: NothingToChangeCardProps) {
    const { t } = useTranslation();

    if (suspended) {
        return (
            <SectionCard
                title={t('This member is suspended')}
                description={t(
                    'Reinstate them under Settings → Organization to make changes.',
                )}
            />
        );
    }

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
