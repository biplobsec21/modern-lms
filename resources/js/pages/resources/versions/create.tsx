import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { SupersedeForm } from '@/features/resources/components/supersede-form';
import type {
    ResourceDetails,
    ResourceFormOptions,
} from '@/features/resources/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index, show } from '@/routes/organization/resources';
import { create } from '@/routes/organization/resources/versions';

/*
 * Supersede a resource (openspec: resource-library, RES-05, RES-10): give
 * it a new file, a new address or a new edition, with a note on what
 * changed. The version it has now stays in its history. The form takes
 * part in edit-conflict detection (openspec: edit-conflicts).
 */

type Props = {
    resource: ResourceDetails;
    options: ResourceFormOptions;
};

export default function ResourceVersionsCreate({ resource, options }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Supersede :title', { title: resource.title })} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Supersede :title', { title: resource.title })}
                    description={resource.kindLabel}
                />

                <SupersedeForm resource={resource} options={options} />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
ResourceVersionsCreate.layout = (props: {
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
                          title: translate(props.translations, 'Supersede'),
                          href: create([organization, resource.id]),
                      },
                  ]
                : []),
        ],
    };
};
