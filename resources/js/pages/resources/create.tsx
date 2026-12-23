import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { ResourceForm } from '@/features/resources/components/resource-form';
import { ResourceKindSwitch } from '@/features/resources/components/resource-kind-switch';
import { RESOURCE_KINDS } from '@/features/resources/lib/resource-kinds';
import type {
    ResourceFormOptions,
    ResourceKind,
} from '@/features/resources/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { create, index, store } from '@/routes/organization/resources';

/*
 * Add a resource to the library (openspec: resource-library, RES-01,
 * RES-02, RES-10): a file, a link or a catalog reference. The kind comes
 * from the page address and is chosen before the form is filled in.
 */

type Props = {
    kind: ResourceKind;
    options: ResourceFormOptions;
};

export default function ResourcesCreate({ kind, options }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('Add resource')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Add resource')}
                    description={t(RESOURCE_KINDS[kind].description)}
                />

                <ResourceKindSwitch kind={kind} />

                <ResourceForm
                    form={store.form(organization)}
                    kind={kind}
                    options={options}
                    submitLabel={t('Add resource')}
                    cancelHref={index(organization)}
                />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
ResourcesCreate.layout = (props: {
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
        {
            title: translate(props.translations, 'Add resource'),
            href: props.currentOrganization
                ? create(props.currentOrganization.slug)
                : '/',
        },
    ],
});
