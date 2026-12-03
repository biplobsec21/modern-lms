import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { DeleteRoleDialog } from '@/features/access/components/delete-role-dialog';
import { RoleKindBadge } from '@/features/access/components/role-kind-badge';
import type { RoleListItem } from '@/features/access/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { create, edit } from '@/routes/organization/roles';

export type RolesTableProps = {
    roles: RoleListItem[];
    /** The signed-in user may create (and so duplicate) roles. */
    canCreate: boolean;
};

/**
 * System templates and custom roles with their permission and holder
 * counts. Custom roles can be edited and, once nobody holds them, deleted;
 * any role can be duplicated into a new custom role.
 */
export function RolesTable({ roles, canCreate }: RolesTableProps) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const numberFormat = new Intl.NumberFormat(locale);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [roleToDelete, setRoleToDelete] = useState<RoleListItem | null>(null);

    const confirmDelete = (role: RoleListItem) => {
        setRoleToDelete(role);
        setDeleteOpen(true);
    };

    const columns: DataTableColumn<RoleListItem>[] = [
        {
            key: 'name',
            header: t('Name'),
            cell: (row) =>
                row.canEdit ? (
                    <Link
                        href={edit([organization, row.id])}
                        className="font-medium underline-offset-4 hover:underline"
                    >
                        {row.name}
                    </Link>
                ) : (
                    <span className="font-medium">{row.name}</span>
                ),
        },
        {
            key: 'kind',
            header: t('Type'),
            cell: (row) => <RoleKindBadge system={row.system} />,
        },
        {
            key: 'permissions',
            header: t('Permissions'),
            align: 'right',
            cell: (row) => (
                <span className="tabular">
                    {numberFormat.format(row.permissions.length)}
                </span>
            ),
        },
        {
            key: 'holders',
            header: t('Holders'),
            align: 'right',
            cell: (row) => (
                <span className="tabular">
                    {numberFormat.format(row.holders)}
                </span>
            ),
        },
    ];

    const rowActions = (row: RoleListItem) => (
        <>
            {row.canEdit ? (
                <DropdownMenuItem asChild>
                    <Link
                        href={edit([organization, row.id])}
                        className="block w-full cursor-pointer"
                    >
                        {t('Edit')}
                    </Link>
                </DropdownMenuItem>
            ) : null}
            {canCreate ? (
                <DropdownMenuItem asChild>
                    <Link
                        href={create(organization, {
                            query: { from: row.id },
                        })}
                        className="block w-full cursor-pointer"
                    >
                        {t('Duplicate')}
                    </Link>
                </DropdownMenuItem>
            ) : null}
            {row.canEdit ? (
                <DropdownMenuItem
                    variant="destructive"
                    disabled={row.holders > 0}
                    data-test="role-delete"
                    onSelect={() => confirmDelete(row)}
                >
                    {row.holders > 0 ? t('Delete (in use)') : t('Delete')}
                </DropdownMenuItem>
            ) : null}
        </>
    );

    const tableProps = {
        title: t('All roles'),
        description: t(
            'System roles are fixed templates. A custom role can be deleted once nobody holds it.',
        ),
        caption: t('Roles'),
        columns,
        rows: roles,
        getRowKey: (row: RoleListItem) => row.id,
        emptyTitle: t('No roles yet'),
    };

    // Without create or edit rights no row has an action, so the column
    // is left out.
    const hasActions = canCreate || roles.some((role) => role.canEdit);

    return (
        <>
            {hasActions ? (
                <DataTable
                    {...tableProps}
                    actionsHeader={t('Actions')}
                    rowActionsLabel={(row) =>
                        t('Actions for :name', { name: row.name })
                    }
                    rowActions={rowActions}
                />
            ) : (
                <DataTable {...tableProps} />
            )}

            <DeleteRoleDialog
                role={roleToDelete}
                open={deleteOpen}
                onOpenChange={setDeleteOpen}
            />
        </>
    );
}
