import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import type { AcademicPeriod } from '@/features/periods/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';

export type PeriodsTableProps = {
    /** Newest start date first, as the server sends them. */
    periods: AcademicPeriod[];
    onEdit: (period: AcademicPeriod) => void;
    onDelete: (period: AcademicPeriod) => void;
};

/** The organization's periods with their dates and an actions menu. */
export function PeriodsTable({ periods, onEdit, onDelete }: PeriodsTableProps) {
    const { t } = useTranslation();
    const { day } = useDateFormat();

    const dateCell = (value: string) => (
        <time dateTime={value} className="tabular whitespace-nowrap">
            {day(value)}
        </time>
    );

    const columns: DataTableColumn<AcademicPeriod>[] = [
        {
            key: 'name',
            header: t('Name'),
            cell: (row) => <span className="font-medium">{row.name}</span>,
        },
        {
            key: 'startsOn',
            header: t('Starts on'),
            cell: (row) => dateCell(row.startsOn),
        },
        {
            key: 'endsOn',
            header: t('Ends on'),
            cell: (row) => dateCell(row.endsOn),
        },
        {
            key: 'gradesCloseOn',
            header: t('Grades close on'),
            cell: (row) => dateCell(row.gradesCloseOn),
        },
    ];

    return (
        <DataTable
            caption={t('Academic periods')}
            columns={columns}
            rows={periods}
            getRowKey={(row) => row.id}
            emptyTitle={t('No periods yet')}
            emptyDescription={t(
                'Add the terms or intakes your organization runs.',
            )}
            actionsHeader={t('Actions')}
            rowActionsLabel={(row) =>
                t('Actions for :name', { name: row.name })
            }
            rowActions={(row) => (
                <>
                    <DropdownMenuItem
                        data-test="period-edit"
                        onSelect={() => onEdit(row)}
                    >
                        {t('Edit')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        variant="destructive"
                        data-test="period-delete"
                        onSelect={() => onDelete(row)}
                    >
                        {t('Delete')}
                    </DropdownMenuItem>
                </>
            )}
        />
    );
}
