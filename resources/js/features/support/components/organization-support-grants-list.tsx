import { useState } from 'react';
import { ApproveSupportGrantDialog } from '@/features/support/components/approve-support-grant-dialog';
import { DenySupportGrantModal } from '@/features/support/components/deny-support-grant-modal';
import { EndSupportGrantDialog } from '@/features/support/components/end-support-grant-dialog';
import { OrganizationSupportGrantItem } from '@/features/support/components/organization-support-grant-item';
import type { OrganizationSupportGrantAction } from '@/features/support/components/organization-support-grant-item';
import type { OrganizationSupportGrant } from '@/features/support/types';
import { useTranslation } from '@/hooks/use-translation';

export type OrganizationSupportGrantsListProps = {
    grants: OrganizationSupportGrant[];
};

/**
 * Every support grant of the organization, newest first, with the approve,
 * deny and end dialogs.
 */
export function OrganizationSupportGrantsList({
    grants,
}: OrganizationSupportGrantsListProps) {
    const { t } = useTranslation();
    // The grant stays selected after a dialog closes, so its text does not
    // change while the closing animation runs.
    const [dialog, setDialog] = useState<OrganizationSupportGrantAction | null>(
        null,
    );
    const [selected, setSelected] = useState<OrganizationSupportGrant | null>(
        null,
    );

    const dialogProps = (name: OrganizationSupportGrantAction) => ({
        grant: selected,
        open: dialog === name,
        onOpenChange: (isOpen: boolean) => setDialog(isOpen ? name : null),
    });

    if (grants.length === 0) {
        return (
            <div className="rounded-lg border border-dashed px-card py-8 text-center">
                <p className="text-sm font-medium">
                    {t('No support requests yet')}
                </p>
                <p className="mt-1 text-xs text-muted-foreground">
                    {t(
                        'When platform staff ask to look at this organization, the request appears here and the owners are told.',
                    )}
                </p>
            </div>
        );
    }

    return (
        <>
            <ul className="divide-y">
                {grants.map((grant) => (
                    <OrganizationSupportGrantItem
                        key={grant.publicId}
                        grant={grant}
                        onAction={(action, next) => {
                            setSelected(next);
                            setDialog(action);
                        }}
                    />
                ))}
            </ul>

            <ApproveSupportGrantDialog {...dialogProps('approve')} />
            <DenySupportGrantModal {...dialogProps('deny')} />
            <EndSupportGrantDialog {...dialogProps('end')} />
        </>
    );
}
