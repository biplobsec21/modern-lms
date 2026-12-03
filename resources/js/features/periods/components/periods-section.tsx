import { Plus } from 'lucide-react';
import { useState } from 'react';
import { Heading } from '@/components/common/heading';
import { Button } from '@/components/ui/button';
import { DeletePeriodDialog } from '@/features/periods/components/delete-period-dialog';
import { PeriodFormDialog } from '@/features/periods/components/period-form-dialog';
import { PeriodsTable } from '@/features/periods/components/periods-table';
import type { AcademicPeriod } from '@/features/periods/types';
import { useTranslation } from '@/hooks/use-translation';

export type PeriodsSectionProps = {
    periods: AcademicPeriod[];
};

type PeriodDialog = 'form' | 'delete';

/**
 * "Academic periods" section: the table with the create, edit and delete
 * dialogs.
 */
export function PeriodsSection({ periods }: PeriodsSectionProps) {
    const { t } = useTranslation();
    // The period stays selected after a dialog closes, so its text does not
    // change while the closing animation runs.
    const [dialog, setDialog] = useState<PeriodDialog | null>(null);
    const [selected, setSelected] = useState<AcademicPeriod | null>(null);

    const open = (next: PeriodDialog, period: AcademicPeriod | null) => {
        setSelected(period);
        setDialog(next);
    };

    const dialogProps = (name: PeriodDialog) => ({
        open: dialog === name,
        onOpenChange: (isOpen: boolean) => setDialog(isOpen ? name : null),
    });

    return (
        <section className="space-y-4">
            <div className="flex items-start justify-between gap-3">
                <Heading
                    variant="small"
                    title={t('Academic periods')}
                    description={t(
                        'Terms and intakes your batches run in, with the date grades close.',
                    )}
                />

                <Button
                    data-test="new-period"
                    onClick={() => open('form', null)}
                >
                    <Plus aria-hidden="true" />
                    {t('New period')}
                </Button>
            </div>

            <PeriodsTable
                periods={periods}
                onEdit={(period) => open('form', period)}
                onDelete={(period) => open('delete', period)}
            />

            <PeriodFormDialog period={selected} {...dialogProps('form')} />
            <DeletePeriodDialog period={selected} {...dialogProps('delete')} />
        </section>
    );
}
