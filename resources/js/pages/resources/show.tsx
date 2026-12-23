import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Badge } from '@/components/ui/badge';
import { ArchivedNotice } from '@/features/resources/components/archived-notice';
import { CurrentVersionCard } from '@/features/resources/components/current-version-card';
import { ResourceActions } from '@/features/resources/components/resource-actions';
import { ResourceAvailabilityBadge } from '@/features/resources/components/resource-availability-badge';
import { ResourceDetailsCard } from '@/features/resources/components/resource-details-card';
import { ResourceVersionsCard } from '@/features/resources/components/resource-versions-card';
import { useFileCheckPolling } from '@/features/resources/hooks/use-file-check-polling';
import type {
    ResourceAbilities,
    ResourceDetails,
} from '@/features/resources/types';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index, show } from '@/routes/organization/resources';

/*
 * One resource of the library (openspec: resource-library, RES-02, RES-05,
 * RES-06, RES-10): its details, what its current version offers with the
 * rights note beside it, and every version. `can` is already narrowed by
 * the server to this resource and this viewer. While a file is being
 * checked the page looks again every few seconds.
 */

type Props = {
    resource: ResourceDetails;
    can: ResourceAbilities;
};

export default function ResourcesShow({ resource, can }: Props) {
    useFileCheckPolling(resource.versions);

    return (
        <>
            <Head title={resource.title} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={
                        <span className="inline-flex flex-wrap items-center gap-2">
                            <span className="min-w-0 break-words">
                                {resource.title}
                            </span>
                            <Badge
                                variant="secondary"
                                data-test="resource-type"
                            >
                                {resource.typeLabel}
                            </Badge>
                            <ResourceAvailabilityBadge
                                availability={resource.availability}
                                label={resource.availabilityLabel}
                            />
                        </span>
                    }
                    actions={<ResourceActions resource={resource} can={can} />}
                />

                <div className="grid max-w-4xl gap-4">
                    {resource.archived ? <ArchivedNotice /> : null}

                    <ResourceDetailsCard resource={resource} />
                    <CurrentVersionCard
                        resource={resource}
                        canChange={can.change}
                        canSupersede={can.supersede}
                    />
                    <ResourceVersionsCard
                        kind={resource.kind}
                        versions={resource.versions}
                        canChange={can.change}
                    />
                </div>
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
ResourcesShow.layout = (props: {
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
                  ]
                : []),
        ],
    };
};
