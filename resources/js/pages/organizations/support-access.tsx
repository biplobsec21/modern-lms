import { Head } from '@inertiajs/react';
import { Heading } from '@/components/common/heading';
import { OrganizationSupportGrantsList } from '@/features/support/components/organization-support-grants-list';
import type {
    OrganizationSupportGrant,
    SupportAccessAbilities,
} from '@/features/support/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index } from '@/routes/organization/support-access';

/*
 * The organization's Support access page (PRV-16): platform staff's requests
 * and grants, past and present. Owners approve, deny or end them; holders of
 * "View audit history" see the list.
 */

type Props = {
    /** Newest first, up to 100. */
    grants: OrganizationSupportGrant[];
    can: SupportAccessAbilities;
};

export default function OrganizationSupportAccess({ grants, can }: Props) {
    const { t } = useTranslation();
    const pageTitle = t('Support access');

    return (
        <>
            <Head title={pageTitle} />

            <h1 className="sr-only">{pageTitle}</h1>

            <div className="space-y-4">
                <Heading
                    variant="small"
                    title={pageTitle}
                    description={t(
                        "Platform staff can see this organization's pages, read-only, only while an owner-approved grant is active. Every page they open is recorded in the audit history.",
                    )}
                />

                {!can.decide ? (
                    <p className="text-xs text-muted-foreground">
                        {t('Only owners can approve, deny or end access.')}
                    </p>
                ) : null}

                <OrganizationSupportGrantsList grants={grants} />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
OrganizationSupportAccess.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Support access'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
    ],
});
