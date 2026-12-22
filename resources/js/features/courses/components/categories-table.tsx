import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import type { CourseCategory } from '@/features/courses/types';
import { useTranslation } from '@/hooks/use-translation';

export type CategoriesTableProps = {
    /** By name, as the server sends them. */
    categories: CourseCategory[];
    onRename: (category: CourseCategory) => void;
    onDelete: (category: CourseCategory) => void;
};

/** The course categories with their number of courses and an actions menu. */
export function CategoriesTable({
    categories,
    onRename,
    onDelete,
}: CategoriesTableProps) {
    const { t, locale } = useTranslation();
    const number = new Intl.NumberFormat(locale);

    const columns: DataTableColumn<CourseCategory>[] = [
        {
            key: 'name',
            header: t('Name'),
            cell: (row) => <span className="font-medium">{row.name}</span>,
        },
        {
            key: 'courses',
            header: t('Courses'),
            align: 'right',
            className: 'w-px',
            cell: (row) => (
                <span className="tabular">{number.format(row.courses)}</span>
            ),
        },
    ];

    return (
        <DataTable
            title={t('All categories')}
            caption={t('Course categories')}
            columns={columns}
            rows={categories}
            getRowKey={(row) => row.id}
            emptyTitle={t('No categories yet')}
            emptyDescription={t('Add a category to group your courses.')}
            actionsHeader={t('Actions')}
            rowActionsLabel={(row) =>
                t('Actions for :name', { name: row.name })
            }
            rowActions={(row) => (
                <>
                    <DropdownMenuItem
                        data-test="category-rename"
                        onSelect={() => onRename(row)}
                    >
                        {t('Rename')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        variant="destructive"
                        data-test="category-delete"
                        onSelect={() => onDelete(row)}
                    >
                        {t('Delete')}
                    </DropdownMenuItem>
                </>
            )}
        />
    );
}
