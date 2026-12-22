import { Head } from '@inertiajs/react';
import { Heading } from '@/components/common/heading';
import { OrganizationFeaturesList } from '@/features/feature-flags/components/organization-features-list';
import type { OrganizationFeatureRow } from '@/features/feature-flags/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index } from '@/routes/organization/features';

/*
 * Settings → Features (ORG-11; openspec: feature-flags): the optional
 * modules this organization may switch. Reachable only with
 * "feature:manage".
 */

type Props = {
    /** The modules offered to organizations, in catalogue order. */
    flags: OrganizationFeatureRow[];
};

export default function OrganizationFeatures({ flags }: Props) {
    const { t } = useTranslation();
    const pageTitle = t('Features');

    return (
        <>
            <Head title={pageTitle} />

            <h1 className="sr-only">{pageTitle}</h1>

            <div className="space-y-4">
                <Heading
                    variant="small"
                    title={pageTitle}
                    description={t(
                        'Optional features your organization can switch on or off.',
                    )}
                />

                <OrganizationFeaturesList features={flags} />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
OrganizationFeatures.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Features'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
    ],
});
