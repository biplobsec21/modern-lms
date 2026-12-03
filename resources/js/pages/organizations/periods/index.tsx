import { Head } from '@inertiajs/react';
import { PeriodsSection } from '@/features/periods/components/periods-section';
import type { AcademicPeriod } from '@/features/periods/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index } from '@/routes/organization/periods';

/*
 * The organization's academic and training periods (openspec:
 * academic-periods, ORG-03, ORG-14). Reachable only with "period:manage".
 */

type Props = {
    /** Newest start date first. */
    periods: AcademicPeriod[];
};

export default function OrganizationPeriods({ periods }: Props) {
    const { t } = useTranslation();
    const pageTitle = t('Academic periods');

    return (
        <>
            <Head title={pageTitle} />

            <h1 className="sr-only">{pageTitle}</h1>

            <PeriodsSection periods={periods} />
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
OrganizationPeriods.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Academic periods'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
    ],
});
