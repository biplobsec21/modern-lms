import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import type { AcademicPeriod } from '@/features/periods/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/organization/periods';

export type DeletePeriodDialogProps = {
    period: Pick<AcademicPeriod, 'id' | 'name'> | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms deleting a period. */
export function DeletePeriodDialog({
    period,
    open,
    onOpenChange,
}: DeletePeriodDialogProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [processing, setProcessing] = useState(false);

    const deletePeriod = () => {
        if (!period) {
            return;
        }

        router.visit(destroy([organization, period.id]), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <ConfirmDialog
            open={open}
            onOpenChange={onOpenChange}
            title={t('Delete period')}
            description={t(
                'Are you sure you want to delete the period :name? This cannot be undone.',
                { name: period?.name ?? '' },
            )}
            cancelLabel={t('Keep period')}
            confirmLabel={t('Delete period')}
            confirmTestId="delete-period-confirm"
            processing={processing}
            onConfirm={deletePeriod}
        />
    );
}
