import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { PlatformFeaturesSection } from '@/features/feature-flags/components/platform-features-section';
import type { PlatformFeatureRow } from '@/features/feature-flags/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index } from '@/routes/platform/features';

/*
 * Platform console (administrators): the default and lock of every optional
 * module (ORG-11; openspec: feature-flags).
 */

type Props = {
    /** Every module of the catalogue, in catalogue order. */
    flags: PlatformFeatureRow[];
};

export default function PlatformFeaturesIndex({ flags }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Features')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Features')}
                    description={t(
                        "Defaults and locks for the optional modules. A locked module has the platform's state in every organization.",
                    )}
                />

                <PlatformFeaturesSection features={flags} />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
PlatformFeaturesIndex.layout = (props: { translations?: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Features'),
            href: index(),
        },
    ],
});
