import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { RoleBadges } from '@/components/data/role-badges';
import { StatusBadge } from '@/components/data/status-badge';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { UserStatusBadge } from '@/features/users/components/user-status-badge';
import type { ManagedUser } from '@/features/users/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { edit } from '@/routes/users';

export type UsersTableProps = {
    users: ManagedUser[];
    emptyTitle: string;
    emptyDescription?: string;
    /** Search and filters shown in the table's toolbar. */
    toolbar?: ReactNode;
};

/**
 * The organization's users with an edit link per row. Names, numbers and
 * emails are organization data and are rendered as-is.
 */
export function UsersTable({
    users,
    emptyTitle,
    emptyDescription,
    toolbar,
}: UsersTableProps) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const dateFormat = new Intl.DateTimeFormat(locale, { dateStyle: 'medium' });

    const columns: DataTableColumn<ManagedUser>[] = [
        {
            key: 'name',
            header: t('Name'),
            cell: (row) => (
                <span className="inline-flex items-center gap-2">
                    <Link
                        href={edit([organization, row.publicId])}
                        className="font-medium underline-offset-4 hover:underline"
                    >
                        {row.name}
                    </Link>
                    {row.is_self ? (
                        <StatusBadge tone="neutral">{t('You')}</StatusBadge>
                    ) : null}
                </span>
            ),
        },
        {
            key: 'mobile',
            header: t('Mobile number'),
            cell: (row) => (
                <span dir="ltr" className="tabular">
                    {row.mobile}
                </span>
            ),
        },
        {
            key: 'email',
            header: t('Email'),
            cell: (row) =>
                row.email ? (
                    <span className="text-muted-foreground">{row.email}</span>
                ) : (
                    <span className="text-muted-foreground">
                        <span aria-hidden="true">—</span>
                        <span className="sr-only">{t('Not provided')}</span>
                    </span>
                ),
        },
        {
            key: 'roles',
            header: t('Roles'),
            cell: (row) => <RoleBadges roles={row.roles} />,
        },
        {
            key: 'status',
            header: t('Status'),
            cell: (row) => <UserStatusBadge user={row} />,
        },
        {
            key: 'created',
            header: t('Created'),
            cell: (row) => (
                <span className="text-muted-foreground">
                    {row.created_at
                        ? dateFormat.format(new Date(row.created_at))
                        : '—'}
                </span>
            ),
        },
    ];

    return (
        <DataTable
            title={t('All users')}
            caption={t('Users')}
            columns={columns}
            rows={users}
            getRowKey={(row) => row.publicId}
            emptyTitle={emptyTitle}
            emptyDescription={emptyDescription}
            toolbar={toolbar}
            actionsHeader={t('Actions')}
            rowActionsLabel={(row) =>
                t('Actions for :name', { name: row.name })
            }
            rowActions={(row) => (
                <DropdownMenuItem asChild>
                    <Link
                        href={edit([organization, row.publicId])}
                        className="block w-full cursor-pointer"
                    >
                        {t('Edit')}
                    </Link>
                </DropdownMenuItem>
            )}
        />
    );
}
