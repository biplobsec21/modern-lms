import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Card, CardContent } from '@/components/ui/card';
import { RoleForm } from '@/features/access/components/role-form';
import { grantablePermissions } from '@/features/access/lib/grantable-permissions';
import type { PermissionGroupData } from '@/features/access/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { create, index, store } from '@/routes/organization/roles';
import type { RoleOption } from '@/types/roles';

/*
 * New custom role (openspec: roles-and-permissions, ROL-01, ROL-06).
 * `?from=<role>` starts from another role's permissions.
 */

type Props = {
    catalogue: PermissionGroupData[];
    /** The role being duplicated, with its permissions. */
    from: RoleOption | null;
};

export default function RolesCreate({ catalogue, from }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    // A duplicate starts with the permissions the signed-in user may grant.
    const startingPermissions = from
        ? grantablePermissions(catalogue, from.permissions)
        : [];
    const leftOut = from
        ? from.permissions.length - startingPermissions.length
        : 0;

    return (
        <>
            <Head title={t('New role')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('New role')}
                    description={
                        from
                            ? t(
                                  'Starts with the permissions of :role. Give the new role its own name.',
                                  { role: from.name },
                              )
                            : t(
                                  'Name the role and choose the permissions it grants.',
                              )
                    }
                />

                {leftOut > 0 ? (
                    <p role="status" className="text-sm text-muted-foreground">
                        {t(
                            'Permissions you do not hold were left out: :count.',
                            { count: leftOut },
                        )}
                    </p>
                ) : null}

                <Card className="max-w-4xl">
                    <CardContent>
                        <RoleForm
                            form={store.form(organization)}
                            catalogue={catalogue}
                            defaultPermissions={startingPermissions}
                            submitLabel={t('Create role')}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

RolesCreate.layout = (props: {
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
            title: translate(props.translations, 'New role'),
            href: props.currentOrganization
                ? create(props.currentOrganization.slug)
                : '/',
        },
    ],
});
