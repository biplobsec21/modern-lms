import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { LogOutButton } from '@/features/organizations/components/log-out-button';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { noOrganization } from '@/routes';

/*
 * Shown instead of an organization's pages while it is suspended or
 * archived. The "continue" link lands on another organization the person
 * belongs to, or on the no-organization page when there is none.
 */

type Props = {
    organizationName: string;
};

export default function OrganizationUnavailable({ organizationName }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Organization not available')} />

            <div className="grid gap-3">
                <p className="text-center text-sm text-muted-foreground">
                    {t(
                        ':organization is not available at the moment. Contact its administrator if you think this is a mistake.',
                        { organization: organizationName },
                    )}
                </p>

                <Button className="mt-2 w-full" asChild>
                    <Link href={noOrganization()} data-test="continue-link">
                        {t('Continue')}
                    </Link>
                </Button>

                <LogOutButton />
            </div>
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
OrganizationUnavailable.layout = (props: { translations?: Translations }) => ({
    title: translate(props.translations, 'Organization not available'),
    description: translate(
        props.translations,
        'This organization is suspended or archived.',
    ),
});
