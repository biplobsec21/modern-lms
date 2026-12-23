import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Pagination } from '@/components/data/pagination';
import { AddResourceMenu } from '@/features/resources/components/add-resource-menu';
import { ResourceLibrary } from '@/features/resources/components/resource-library';
import { isFiltering } from '@/features/resources/lib/resource-filters';
import { resourcesEmptyState } from '@/features/resources/lib/resources-empty-state';
import type {
    PaginatedResources,
    ResourceFilterOptions,
    ResourceFilters,
} from '@/features/resources/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index } from '@/routes/organization/resources';

/*
 * The organization's resource library (openspec: resource-library, RES-04):
 * files, links and catalog references, searchable by title, author or ISBN
 * and filtered by type, language, tag, availability or to the resources the
 * signed-in user added. Without an availability filter the server leaves
 * archived resources out.
 */

type Props = {
    resources: PaginatedResources;
    filters: ResourceFilters;
    options: ResourceFilterOptions;
    can: { create: boolean };
};

export default function ResourcesIndex({
    resources,
    filters,
    options,
    can,
}: Props) {
    const { t } = useTranslation();
    const empty = resourcesEmptyState(t, isFiltering(filters), can.create);

    return (
        <>
            <Head title={t('Resources')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Resources')}
                    description={t(
                        'Files, links and catalog references your organization uses for teaching.',
                    )}
                    actions={can.create ? <AddResourceMenu /> : null}
                />

                <ResourceLibrary
                    resources={resources.data}
                    filters={filters}
                    options={options}
                    canCreate={can.create}
                />

                <Pagination meta={resources.meta} emptyLabel={empty.title} />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
ResourcesIndex.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Resources'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
    ],
});
