import { Head } from '@inertiajs/react';
import { ManagePasskeys } from '@/features/account/components/manage-passkeys';
import { ManageTwoFactor } from '@/features/account/components/manage-two-factor';
import { UpdatePasswordForm } from '@/features/account/components/update-password-form';
import type { SecurityPageProps } from '@/features/account/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit } from '@/routes/security';

export default function Security(props: SecurityPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Security settings')} />

            <h1 className="sr-only">{t('Security settings')}</h1>

            <UpdatePasswordForm passwordRules={props.passwordRules} />

            <ManageTwoFactor
                canManageTwoFactor={props.canManageTwoFactor}
                requiresConfirmation={props.requiresConfirmation}
                twoFactorEnabled={props.twoFactorEnabled}
            />

            <ManagePasskeys
                canManagePasskeys={props.canManagePasskeys}
                passkeys={props.passkeys}
            />
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
Security.layout = (props: { translations?: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Security settings'),
            href: edit(),
        },
    ],
});
