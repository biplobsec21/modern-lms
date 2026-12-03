import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Pagination } from '@/components/data/pagination';
import { AuditExportButton } from '@/features/audit/components/audit-export-button';
import { AuditFiltersForm } from '@/features/audit/components/audit-filters-form';
import { AuditTable } from '@/features/audit/components/audit-table';
import type {
    AuditAbilities,
    AuditFilterOptions,
    AuditFilters,
    PaginatedAuditEntries,
} from '@/features/audit/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index } from '@/routes/organization/audit';

/*
 * The organization's audit history (openspec: audit-trail, AUD-04).
 */

type Props = {
    entries: PaginatedAuditEntries;
    filters: AuditFilters;
    options: AuditFilterOptions;
    maxExportRows: number;
    can: AuditAbilities;
};

export default function OrganizationAudit({
    entries,
    filters,
    options,
    maxExportRows,
    can,
}: Props) {
    const { t } = useTranslation();
    // Times in the table are shown in the organization's time zone.
    const { timeZone } = useDateFormat();
    const filtered = Object.values(filters).some((value) => value !== null);

    return (
        <>
            <Head title={t('Audit log')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Audit log')}
                    description={t(
                        'Who changed what in your organization, and when. Times are in :timezone. Exports hold at most :max entries.',
                        {
                            timezone: timeZone,
                            max: maxExportRows.toLocaleString(),
                        },
                    )}
                    actions={
                        can.export ? (
                            <AuditExportButton filters={filters} />
                        ) : null
                    }
                />

                <AuditFiltersForm filters={filters} options={options} />

                <AuditTable
                    entries={entries.data}
                    emptyTitle={
                        filtered
                            ? t('No entries match these filters')
                            : t('Nothing has been recorded yet')
                    }
                    emptyDescription={
                        filtered
                            ? t('Try a wider date range or clear the filters.')
                            : undefined
                    }
                />

                <Pagination meta={entries.meta} emptyLabel={t('No entries')} />
            </div>
        </>
    );
}

OrganizationAudit.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Audit log'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
    ],
});
