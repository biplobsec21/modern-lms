import type { ReactNode } from 'react';
import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { PlatformOrganizationStatusBadge } from '@/features/platform/components/platform-organization-status-badge';
import type { PlatformOrganization } from '@/features/platform/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';

export type PlatformOrganizationsTableProps = {
    organizations: PlatformOrganization[];
    emptyTitle: string;
    emptyDescription?: string;
    /** Search and filters shown in the table's toolbar. */
    toolbar?: ReactNode;
    /** The signed-in staff member may suspend, reactivate or archive. */
    canChangeStatus: boolean;
    onChangeStatus: (organization: PlatformOrganization) => void;
    onRequestSupport: (organization: PlatformOrganization) => void;
};

/**
 * Every organization on the platform with its status and member counts, but
 * nothing from inside it (ROL-12). Row actions change the status
 * (administrators) or ask for support access (any staff, active only).
 */
export function PlatformOrganizationsTable({
    organizations,
    emptyTitle,
    emptyDescription,
    toolbar,
    canChangeStatus,
    onChangeStatus,
    onRequestSupport,
}: PlatformOrganizationsTableProps) {
    const { t, locale } = useTranslation();
    const { date } = useDateFormat();
    const number = new Intl.NumberFormat(locale);

    const columns: DataTableColumn<PlatformOrganization>[] = [
        {
            key: 'name',
            header: t('Organization'),
            cell: (row) => (
                <span className="flex flex-col">
                    <span className="font-medium">{row.name}</span>
                    <span dir="ltr" className="text-xs text-muted-foreground">
                        /{row.slug}
                    </span>
                </span>
            ),
        },
        {
            key: 'status',
            header: t('Status'),
            cell: (row) => (
                <span className="flex flex-col">
                    <PlatformOrganizationStatusBadge organization={row} />
                    {row.statusChangedAt ? (
                        <span className="text-xs text-muted-foreground">
                            {t('Since :date', {
                                date: date(row.statusChangedAt),
                            })}
                        </span>
                    ) : null}
                </span>
            ),
        },
        {
            key: 'owners',
            header: t('Owners'),
            align: 'right',
            cell: (row) => (
                <span className="tabular">
                    {number.format(row.activeOwners)}
                </span>
            ),
        },
        {
            key: 'members',
            header: t('Members'),
            align: 'right',
            cell: (row) => (
                <span className="tabular">
                    {number.format(row.activeMembers)}
                </span>
            ),
        },
        {
            key: 'created',
            header: t('Created'),
            cell: (row) => (
                <span className="text-muted-foreground">
                    {row.createdAt ? date(row.createdAt) : '—'}
                </span>
            ),
        },
    ];

    return (
        <DataTable
            title={t('All organizations')}
            caption={t('Organizations')}
            columns={columns}
            rows={organizations}
            getRowKey={(row) => row.publicId}
            emptyTitle={emptyTitle}
            emptyDescription={emptyDescription}
            toolbar={toolbar}
            actionsHeader={t('Actions')}
            rowActionsLabel={(row) =>
                t('Actions for :name', { name: row.name })
            }
            rowActions={(row) => (
                <>
                    {canChangeStatus ? (
                        <DropdownMenuItem
                            className="cursor-pointer"
                            data-test="organization-change-status"
                            onSelect={() => onChangeStatus(row)}
                        >
                            {t('Change status')}
                        </DropdownMenuItem>
                    ) : null}
                    <DropdownMenuItem
                        className="cursor-pointer"
                        data-test="organization-request-support"
                        disabled={row.status !== 'active'}
                        onSelect={() => onRequestSupport(row)}
                    >
                        {t('Request support access')}
                    </DropdownMenuItem>
                </>
            )}
        />
    );
}
