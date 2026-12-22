import { Heading } from '@/components/common/heading';
import { useTranslation } from '@/hooks/use-translation';

/**
 * Accounts are not deleted on the spot: until deletion can be requested here
 * (ACC-09), platform support handles it.
 */
export function DeleteAccountNotice() {
    const { t } = useTranslation();

    return (
        <Heading
            variant="small"
            title={t('Delete account')}
            description={t('To delete your account, contact platform support.')}
        />
    );
}
