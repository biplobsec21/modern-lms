import { useState } from 'react';
import { CancelSupportGrantDialog } from '@/features/support/components/cancel-support-grant-dialog';
import { StaffSupportGrantItem } from '@/features/support/components/staff-support-grant-item';
import type { StaffSupportGrant } from '@/features/support/types';
import { useTranslation } from '@/hooks/use-translation';

export type StaffSupportGrantsListProps = {
    grants: StaffSupportGrant[];
};

/** The staff member's support grants, newest first, with cancelling. */
export function StaffSupportGrantsList({
    grants,
}: StaffSupportGrantsListProps) {
    const { t } = useTranslation();
    // The grant stays selected after the dialog closes, so its text does not
    // change while the closing animation runs.
    const [selected, setSelected] = useState<StaffSupportGrant | null>(null);
    const [open, setOpen] = useState(false);

    return (
        <section
            aria-labelledby="staff-support-grants-title"
            className="overflow-hidden rounded-xl border bg-card text-card-foreground"
        >
            <h2
                id="staff-support-grants-title"
                className="border-b p-card text-base font-semibold"
            >
                {t('Your requests')}
            </h2>

            {grants.length === 0 ? (
                <div className="px-card py-10 text-center">
                    <p className="text-sm font-medium">
                        {t('No support requests yet')}
                    </p>
                    <p className="mt-1 text-xs text-muted-foreground">
                        {t(
                            'To look at an organization, choose "Request support access" in its row on the organization list. Its owners decide.',
                        )}
                    </p>
                </div>
            ) : (
                <ul className="divide-y">
                    {grants.map((grant) => (
                        <StaffSupportGrantItem
                            key={grant.publicId}
                            grant={grant}
                            onCancel={(next) => {
                                setSelected(next);
                                setOpen(true);
                            }}
                        />
                    ))}
                </ul>
            )}

            <CancelSupportGrantDialog
                grant={selected}
                open={open}
                onOpenChange={setOpen}
            />
        </section>
    );
}
