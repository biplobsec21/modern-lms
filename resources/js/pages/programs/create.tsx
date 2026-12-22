import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Card, CardContent } from '@/components/ui/card';
import { ProgramForm } from '@/features/programs/components/program-form';
import type { ProgramFormOptions } from '@/features/programs/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { create, index, store } from '@/routes/organization/programs';

/*
 * Programs: create a program (CRS-03; openspec: programs-and-courses,
 * capability programs). A new program starts as a draft.
 */

type Props = {
    options: ProgramFormOptions;
};

export default function ProgramsCreate({ options }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('New program')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('New program')}
                    description={t('A new program starts as a draft.')}
                />

                <Card className="max-w-3xl">
                    <CardContent>
                        <ProgramForm
                            form={store.form(organization)}
                            options={options}
                            submitLabel={t('Create program')}
                            cancelHref={index(organization)}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ProgramsCreate.layout = (props: {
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
        {
            title: translate(props.translations, 'New program'),
            href: props.currentOrganization
                ? create(props.currentOrganization.slug)
                : '/',
        },
    ],
});
