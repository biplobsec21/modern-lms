import { Head } from '@inertiajs/react';
import { LogOutButton } from '@/features/organizations/components/log-out-button';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';

/*
 * Shown to a signed-in person who is not an active member of any active
 * organization. Only an organization administrator can invite them, so the
 * page explains that and offers to sign out.
 */
export default function NoOrganization() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('No organization')} />

            <div className="grid gap-5">
                <p className="text-center text-sm text-muted-foreground">
                    {t(
                        'Ask an administrator of your organization to invite you. You can sign in again once you have accepted the invitation.',
                    )}
                </p>

                <LogOutButton />
            </div>
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
NoOrganization.layout = (props: { translations?: Translations }) => ({
    title: translate(props.translations, 'No organization'),
    description: translate(
        props.translations,
        'You are not an active member of any organization.',
    ),
});
