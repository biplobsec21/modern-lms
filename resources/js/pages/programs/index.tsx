import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Pagination } from '@/components/data/pagination';
import { Button } from '@/components/ui/button';
import { ProgramsSearch } from '@/features/programs/components/programs-search';
import { ProgramsTable } from '@/features/programs/components/programs-table';
import { programsEmptyState } from '@/features/programs/lib/programs-empty-state';
import type {
    PaginatedPrograms,
    ProgramFilters,
} from '@/features/programs/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { create, index } from '@/routes/organization/programs';

/*
 * Programs: the organization's programs, searchable by title or code
 * (CRS-03; openspec: programs-and-courses, capability programs).
 */

type Props = {
    programs: PaginatedPrograms;
    filters: ProgramFilters;
    can: { create: boolean };
};

export default function ProgramsIndex({ programs, filters, can }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const empty = programsEmptyState(t, filters.search !== '', can.create);

    return (
        <>
            <Head title={t('Programs')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Programs')}
                    description={t(
                        'Sets of courses that learners complete as one program.',
                    )}
                    actions={
                        can.create ? (
                            <Button asChild>
                                <Link
                                    href={create(organization)}
                                    data-test="new-program"
                                >
                                    <Plus aria-hidden="true" />
                                    {t('New program')}
                                </Link>
                            </Button>
                        ) : null
                    }
                />

                <ProgramsTable
                    programs={programs.data}
                    emptyTitle={empty.title}
                    emptyDescription={empty.description}
                    toolbar={<ProgramsSearch search={filters.search} />}
                />

                <Pagination meta={programs.meta} emptyLabel={empty.title} />
            </div>
        </>
    );
}

ProgramsIndex.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Programs'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
    ],
});
