import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Card, CardContent } from '@/components/ui/card';
import { DeleteProgramButton } from '@/features/programs/components/delete-program-button';
import { NoOwnerNotice } from '@/features/programs/components/no-owner-notice';
import { ProgramForm } from '@/features/programs/components/program-form';
import type {
    ProgramDetails,
    ProgramFormOptions,
} from '@/features/programs/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit, index, show, update } from '@/routes/organization/programs';

/*
 * Programs: edit a program's details, outcomes and courses (CRS-03;
 * openspec: programs-and-courses, capability programs).
 */

type Props = {
    program: ProgramDetails;
    options: ProgramFormOptions;
    can: { delete: boolean };
};

export default function ProgramsEdit({ program, options, can }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('Edit :name', { name: program.title })} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Edit :name', { name: program.title })}
                    actions={
                        can.delete ? (
                            <DeleteProgramButton program={program} />
                        ) : null
                    }
                />

                <div className="grid max-w-3xl gap-4">
                    {program.owner === null ? <NoOwnerNotice /> : null}

                    <Card>
                        <CardContent>
                            <ProgramForm
                                form={update.form([organization, program.id])}
                                options={options}
                                program={program}
                                submitLabel={t('Save program')}
                                cancelHref={show([organization, program.id])}
                            />
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

ProgramsEdit.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    program?: { id: string; title: string };
}) => {
    const organization = props.currentOrganization?.slug;
    const program = props.program;

    return {
        breadcrumbs: [
            {
                title: translate(props.translations, 'Programs'),
                href: organization ? index(organization) : '/',
            },
            {
                // The program's own title: organization content, shown as-is.
                title: program?.title ?? '',
                href:
                    organization && program
                        ? show([organization, program.id])
                        : '/',
            },
            {
                title: translate(props.translations, 'Edit'),
                href:
                    organization && program
                        ? edit([organization, program.id])
                        : '/',
            },
        ],
    };
};
