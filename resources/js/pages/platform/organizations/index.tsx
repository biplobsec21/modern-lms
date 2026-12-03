import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Pagination } from '@/components/data/pagination';
import { Button } from '@/components/ui/button';
import { PlatformOrganizationsSection } from '@/features/platform/components/platform-organizations-section';
import type {
    PaginatedPlatformOrganizations,
    PlatformOrganizationAbilities,
    PlatformOrganizationFilters,
    PlatformStatusOption,
} from '@/features/platform/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { create, index } from '@/routes/platform/organizations';

/*
 * Platform console: every organization on the platform (ORG-01), with
 * status changes for administrators and support access requests (PRV-16).
 */

type Props = {
    organizations: PaginatedPlatformOrganizations;
    filters: PlatformOrganizationFilters;
    statuses: PlatformStatusOption[];
    can: PlatformOrganizationAbilities;
};

export default function PlatformOrganizationsIndex({
    organizations,
    filters,
    statuses,
    can,
}: Props) {
    const { t } = useTranslation();
    const filtered = filters.search !== '' || filters.status !== null;
    const emptyTitle = filtered
        ? t('No organizations match these filters')
        : t('No organizations yet');

    return (
        <>
            <Head title={t('Organizations')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Organizations')}
                    description={t(
                        'Every organization on the platform. You see its status and member counts, not its data.',
                    )}
                    actions={
                        can.create ? (
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus aria-hidden="true" />
                                    {t('Create organization')}
                                </Link>
                            </Button>
                        ) : null
                    }
                />

                <PlatformOrganizationsSection
                    organizations={organizations.data}
                    filters={filters}
                    statuses={statuses}
                    canChangeStatus={can.changeStatus}
                    emptyTitle={emptyTitle}
                    emptyDescription={
                        filtered ? t('Try another name or status.') : undefined
                    }
                />

                <Pagination meta={organizations.meta} emptyLabel={emptyTitle} />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
PlatformOrganizationsIndex.layout = (props: {
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Organizations'),
            href: index(),
        },
    ],
});
