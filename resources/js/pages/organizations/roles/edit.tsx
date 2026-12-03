import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Card, CardContent } from '@/components/ui/card';
import { RoleForm } from '@/features/access/components/role-form';
import type {
    EditableRole,
    PermissionGroupData,
} from '@/features/access/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit, index, update } from '@/routes/organization/roles';

/*
 * Edit a custom role (openspec: roles-and-permissions, ROL-01, ROL-06).
 * Changes apply at once to everyone who holds the role.
 */

type Props = {
    role: EditableRole;
    catalogue: PermissionGroupData[];
};

export default function RolesEdit({ role, catalogue }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('Edit :name', { name: role.name })} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={role.name}
                    description={t(
                        'Holders: :count. Changes apply at once to everyone who holds this role.',
                        { count: role.holders },
                    )}
                />

                <Card className="max-w-4xl">
                    <CardContent>
                        <RoleForm
                            form={update.form([organization, role.id])}
                            catalogue={catalogue}
                            defaultName={role.name}
                            defaultPermissions={role.permissions}
                            submitLabel={t('Save role')}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

RolesEdit.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    role?: { id: string };
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Roles'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
        {
            title: translate(props.translations, 'Edit role'),
            href:
                props.currentOrganization && props.role
                    ? edit([props.currentOrganization.slug, props.role.id])
                    : '/',
        },
    ],
});
