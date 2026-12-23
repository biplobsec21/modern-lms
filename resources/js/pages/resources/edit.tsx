import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { ResourceForm } from '@/features/resources/components/resource-form';
import type {
    ResourceDetails,
    ResourceFormOptions,
} from '@/features/resources/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit, index, show, update } from '@/routes/organization/resources';

/*
 * Edit a resource's details and what describes its current version
 * (openspec: resource-library, RES-02). The file, the address and the
 * edition are changed by superseding, not here. The form takes part in
 * edit-conflict detection (openspec: edit-conflicts).
 */

type Props = {
    resource: ResourceDetails;
    options: ResourceFormOptions;
};

export default function ResourcesEdit({ resource, options }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('Edit :name', { name: resource.title })} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Edit :name', { name: resource.title })}
                    description={resource.kindLabel}
                />

                <ResourceForm
                    form={update.form([organization, resource.id])}
                    kind={resource.kind}
                    resource={resource}
                    options={options}
                    submitLabel={t('Save resource')}
                    cancelHref={show([organization, resource.id])}
                />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
ResourcesEdit.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    resource?: { id: string; title: string };
}) => {
    const organization = props.currentOrganization?.slug;
    const resource = props.resource;

    return {
        breadcrumbs: [
            {
                title: translate(props.translations, 'Resources'),
                href: organization ? index(organization) : '/',
            },
            ...(organization && resource
                ? [
                      {
                          title: resource.title,
                          href: show([organization, resource.id]),
                      },
                      {
                          title: translate(props.translations, 'Edit'),
                          href: edit([organization, resource.id]),
                      },
                  ]
                : []),
        ],
    };
};
