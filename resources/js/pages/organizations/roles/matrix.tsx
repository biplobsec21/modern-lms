import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { PermissionMatrix } from '@/features/access/components/permission-matrix';
import type { PermissionGroupData } from '@/features/access/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index, matrix } from '@/routes/organization/roles';
import type { RoleOption } from '@/types/roles';

/*
 * Every role of the organization against every permission (openspec:
 * roles-and-permissions, ROL-12).
 */

type Props = {
    catalogue: PermissionGroupData[];
    roles: RoleOption[];
};

export default function RolesMatrix({ catalogue, roles }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Permission matrix')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Permission matrix')}
                    description={t(
                        'Which permissions each role grants. A member holds every permission of every role they have.',
                    )}
                />

                <PermissionMatrix catalogue={catalogue} roles={roles} />
            </div>
        </>
    );
}

RolesMatrix.layout = (props: {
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
        {
            title: translate(props.translations, 'Permission matrix'),
            href: props.currentOrganization
                ? matrix(props.currentOrganization.slug)
                : '/',
        },
    ],
});
