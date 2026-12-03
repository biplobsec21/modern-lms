import { StatusBadge } from '@/components/data/status-badge';
import type { StatusBadgeProps } from '@/components/data/status-badge';
import { useTranslation } from '@/hooks/use-translation';
import type { ManagedUser } from '@/features/users/types';

type Props = {
    user: Pick<ManagedUser, 'must_change_password' | 'first_signed_in_at'>;
    variant?: StatusBadgeProps['variant'];
};

/** Account status: a dot and a word, never colour alone. */
export function UserStatusBadge({ user, variant = 'plain' }: Props) {
    const { t } = useTranslation();

    if (user.must_change_password) {
        return (
            <StatusBadge tone="warning" variant={variant}>
                {t('Password change pending')}
            </StatusBadge>
        );
    }

    if (user.first_signed_in_at === null) {
        return (
            <StatusBadge tone="info" variant={variant}>
                {t('Not signed in yet')}
            </StatusBadge>
        );
    }

    return (
        <StatusBadge tone="success" variant={variant}>
            {t('Active')}
        </StatusBadge>
    );
}
