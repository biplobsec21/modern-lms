import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { ResourceAvailabilityBadge } from '@/features/resources/components/resource-availability-badge';
import type { ResourceRow } from '@/features/resources/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/organization/resources';

export type ResourcesTableProps = {
    resources: ResourceRow[];
    emptyTitle: string;
    emptyDescription?: string;
    /** A control under the empty text, e.g. "Clear filters". */
    emptyAction?: ReactNode;
    /** Search and filters shown in the table's toolbar. */
    toolbar?: ReactNode;
};

/**
 * The library's resources (RES-04), each title linking to the resource
 * page. Titles, authors, version labels and ISBNs are organization data and
 * are rendered as-is.
 */
export function ResourcesTable({
    resources,
    emptyTitle,
    emptyDescription,
    emptyAction,
    toolbar,
}: ResourcesTableProps) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const number = new Intl.NumberFormat(locale);

    /** A dash for sighted users, the words for screen readers. */
    const missing = (text: string) => (
        <span className="text-muted-foreground">
            <span aria-hidden="true">—</span>
            <span className="sr-only">{text}</span>
        </span>
    );

    const columns: DataTableColumn<ResourceRow>[] = [
        {
            key: 'title',
            header: t('Title'),
            // A long title wraps instead of pushing the table wide.
            className: 'min-w-48 whitespace-normal',
            cell: (row) => (
                <div className="grid gap-0.5">
                    <Link
                        href={show([organization, row.id])}
                        data-test="resource-link"
                        className="font-medium break-words underline-offset-4 hover:underline"
                    >
                        {row.title}
                    </Link>
                    {row.identifier ? (
                        <span className="tabular text-xs break-all text-muted-foreground">
                            <span className="sr-only">
                                {t('ISBN or catalog number')}{' '}
                            </span>
                            {row.identifier}
                        </span>
                    ) : null}
                </div>
            ),
        },
        {
            key: 'type',
            header: t('Type'),
            cell: (row) => row.typeLabel,
        },
        {
            key: 'author',
            header: t('Author or source'),
            className: 'max-w-56 whitespace-normal',
            cell: (row) =>
                row.author ? (
                    <span className="break-words">{row.author}</span>
                ) : (
                    missing(t('Not provided'))
                ),
        },
        {
            key: 'language',
            header: t('Language'),
            cell: (row) => row.language ?? missing(t('Not stated')),
        },
        {
            key: 'version',
            header: t('Version'),
            cell: (row) =>
                row.version === null ? (
                    missing(t('None'))
                ) : (
                    <span className="inline-flex items-baseline gap-1.5">
                        <span className="tabular">
                            {number.format(row.version)}
                        </span>
                        {row.versionLabel ? (
                            <span className="text-xs text-muted-foreground">
                                {row.versionLabel}
                            </span>
                        ) : null}
                    </span>
                ),
        },
        {
            key: 'availability',
            header: t('Availability'),
            cell: (row) => (
                <ResourceAvailabilityBadge
                    availability={row.availability}
                    label={row.availabilityLabel}
                    variant="plain"
                />
            ),
        },
    ];

    return (
        <DataTable
            title={t('All resources')}
            caption={t('Resources')}
            columns={columns}
            rows={resources}
            getRowKey={(row) => row.id}
            rowTestId="resource-row"
            emptyTitle={emptyTitle}
            emptyDescription={emptyDescription}
            emptyAction={emptyAction}
            emptyTestId="resources-empty"
            toolbar={toolbar}
        />
    );
}
