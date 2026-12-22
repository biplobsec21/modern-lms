import { Head, usePage } from '@inertiajs/react';
import { Heading } from '@/components/common/heading';
import { ChangeMobileForm } from '@/features/account/components/change-mobile-form';
import { DeleteAccountNotice } from '@/features/account/components/delete-account-notice';
import { ProfileForm } from '@/features/account/components/profile-form';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit } from '@/routes/profile';

export default function Profile() {
    const { auth } = usePage().props;
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Profile settings')} />

            <h1 className="sr-only">{t('Profile settings')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('Profile')}
                    description={t('Update your name and email address')}
                />
                <ProfileForm name={auth.user.name} email={auth.user.email} />
            </div>

            <ChangeMobileForm currentMobile={auth.user.mobile} />

            <DeleteAccountNotice />
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
Profile.layout = (props: { translations?: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Profile settings'),
            href: edit(),
        },
    ],
});
