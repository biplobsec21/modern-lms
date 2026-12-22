import { Head, Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { StatusBadge } from '@/components/data/status-badge';
import { Button } from '@/components/ui/button';
import { DeleteProgramButton } from '@/features/programs/components/delete-program-button';
import { NoOwnerNotice } from '@/features/programs/components/no-owner-notice';
import { ProgramCoursesCard } from '@/features/programs/components/program-courses-card';
import { ProgramDetailsCard } from '@/features/programs/components/program-details-card';
import { ProgramOutcomesCard } from '@/features/programs/components/program-outcomes-card';
import type { ProgramDetails } from '@/features/programs/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit, index, show } from '@/routes/organization/programs';

/*
 * Programs: one program with its outcomes and its courses in program order
 * (CRS-03; openspec: programs-and-courses, capability programs). `can` is
 * decided by the server for this program; the server checks again on every
 * write.
 */

type Props = {
    program: ProgramDetails;
    can: { update: boolean; delete: boolean };
};

export default function ProgramsShow({ program, can }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={program.title} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={
                        <span className="inline-flex flex-wrap items-center gap-2">
                            <span className="tabular font-medium text-muted-foreground">
                                {program.code}
                            </span>
                            {program.title}
                            <StatusBadge tone="neutral">
                                {program.status}
                            </StatusBadge>
                        </span>
                    }
                    actions={
                        can.update || can.delete ? (
                            <>
                                {can.update ? (
                                    <Button variant="outline" asChild>
                                        <Link
                                            href={edit([
                                                organization,
                                                program.id,
                                            ])}
                                            data-test="edit-program"
                                        >
                                            <Pencil aria-hidden="true" />
                                            {t('Edit')}
                                        </Link>
                                    </Button>
                                ) : null}
                                {can.delete ? (
                                    <DeleteProgramButton program={program} />
                                ) : null}
                            </>
                        ) : null
                    }
                />

                <div className="grid max-w-4xl gap-4">
                    {program.owner === null ? <NoOwnerNotice /> : null}
                    <ProgramDetailsCard program={program} />
                    <ProgramOutcomesCard outcomes={program.outcomes} />
                    <ProgramCoursesCard courses={program.courses} />
                </div>
            </div>
        </>
    );
}

ProgramsShow.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    program?: { id: string; title: string };
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Programs'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
        {
            // The program's own title: organization content, shown as-is.
            title: props.program?.title ?? '',
            href:
                props.currentOrganization && props.program
                    ? show([props.currentOrganization.slug, props.program.id])
                    : '/',
        },
    ],
});
