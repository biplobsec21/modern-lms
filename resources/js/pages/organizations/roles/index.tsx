import { Head, Link } from '@inertiajs/react';
import { Grid3x3, Plus } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Button } from '@/components/ui/button';
import { RolesTable } from '@/features/access/components/roles-table';
import type { RoleListItem, RolesAbilities } from '@/features/access/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { create, index, matrix } from '@/routes/organization/roles';

/*
 * The organization's roles: system templates and custom roles (openspec:
 * roles-and-permissions, ROL-01, ROL-03).
 */

type Props = {
    roles: RoleListItem[];
    can: RolesAbilities;
};

export default function RolesIndex({ roles, can }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('Roles')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Roles')}
                    description={t(
                        'Roles bundle permissions. Grant them to people on their user page.',
                    )}
                    actions={
                        <>
                            {can.viewMatrix ? (
                                <Button variant="outline" asChild>
                                    <Link href={matrix(organization)}>
                                        <Grid3x3 aria-hidden="true" />
                                        {t('Permission matrix')}
                                    </Link>
                                </Button>
                            ) : null}
                            {can.create ? (
                                <Button asChild>
                                    <Link
                                        href={create(organization)}
                                        data-test="new-role"
                                    >
                                        <Plus aria-hidden="true" />
                                        {t('New role')}
                                    </Link>
                                </Button>
                            ) : null}
                        </>
                    }
                />

                <RolesTable roles={roles} canCreate={can.create} />
            </div>
        </>
    );
}

RolesIndex.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Roles'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
    ],
});
