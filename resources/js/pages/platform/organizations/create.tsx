import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Card, CardContent } from '@/components/ui/card';
import { CreateOrganizationForm } from '@/features/platform/components/create-organization-form';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { create, index } from '@/routes/platform/organizations';

/*
 * Platform console: create an organization with its first owner (ORG-01).
 * Users cannot create organizations themselves.
 */

export default function PlatformOrganizationsCreate() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Create organization')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Create organization')}
                    description={t(
                        'Set up a new organization and the account of its first owner.',
                    )}
                />

                <Card className="max-w-2xl">
                    <CardContent>
                        <CreateOrganizationForm />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PlatformOrganizationsCreate.layout = (props: {
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Organizations'),
            href: index(),
        },
        {
            title: translate(props.translations, 'Create organization'),
            href: create(),
        },
    ],
});
