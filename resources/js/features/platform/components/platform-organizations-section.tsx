import { useState } from 'react';
import { ChangeOrganizationStatusModal } from '@/features/platform/components/change-organization-status-modal';
import { OrganizationFiltersForm } from '@/features/platform/components/organization-filters-form';
import { PlatformOrganizationsTable } from '@/features/platform/components/platform-organizations-table';
import { RequestSupportModal } from '@/features/platform/components/request-support-modal';
import type {
    PlatformOrganization,
    PlatformOrganizationFilters,
    PlatformStatusOption,
} from '@/features/platform/types';

export type PlatformOrganizationsSectionProps = {
    organizations: PlatformOrganization[];
    filters: PlatformOrganizationFilters;
    statuses: PlatformStatusOption[];
    canChangeStatus: boolean;
    emptyTitle: string;
    emptyDescription?: string;
};

type OrganizationDialog = 'status' | 'support';

/**
 * The organization list with its filters and the status and support access
 * dialogs.
 */
export function PlatformOrganizationsSection({
    organizations,
    filters,
    statuses,
    canChangeStatus,
    emptyTitle,
    emptyDescription,
}: PlatformOrganizationsSectionProps) {
    // The organization stays selected after a dialog closes, so its text
    // does not change while the closing animation runs.
    const [dialog, setDialog] = useState<OrganizationDialog | null>(null);
    const [selected, setSelected] = useState<PlatformOrganization | null>(null);

    const open = (next: OrganizationDialog, row: PlatformOrganization) => {
        setSelected(row);
        setDialog(next);
    };

    const dialogProps = (name: OrganizationDialog) => ({
        open: dialog === name,
        onOpenChange: (isOpen: boolean) => setDialog(isOpen ? name : null),
    });

    return (
        <>
            <PlatformOrganizationsTable
                organizations={organizations}
                emptyTitle={emptyTitle}
                emptyDescription={emptyDescription}
                toolbar={
                    <OrganizationFiltersForm
                        filters={filters}
                        statuses={statuses}
                    />
                }
                canChangeStatus={canChangeStatus}
                onChangeStatus={(row) => open('status', row)}
                onRequestSupport={(row) => open('support', row)}
            />

            {canChangeStatus ? (
                <ChangeOrganizationStatusModal
                    organization={selected}
                    statuses={statuses}
                    {...dialogProps('status')}
                />
            ) : null}
            <RequestSupportModal
                organization={selected}
                {...dialogProps('support')}
            />
        </>
    );
}
