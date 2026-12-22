import { useState } from 'react';
import { AddCategoryForm } from '@/features/courses/components/add-category-form';
import { CategoriesTable } from '@/features/courses/components/categories-table';
import { DeleteCategoryDialog } from '@/features/courses/components/delete-category-dialog';
import { RenameCategoryDialog } from '@/features/courses/components/rename-category-dialog';
import type { CourseCategory } from '@/features/courses/types';

export type CategoriesSectionProps = {
    categories: CourseCategory[];
};

type CategoryDialog = 'rename' | 'delete';

/**
 * The course categories: the add form, the table, and the rename and delete
 * dialogs.
 */
export function CategoriesSection({ categories }: CategoriesSectionProps) {
    // The category stays selected after a dialog closes, so its text does
    // not change while the closing animation runs.
    const [dialog, setDialog] = useState<CategoryDialog | null>(null);
    const [selected, setSelected] = useState<CourseCategory | null>(null);

    const open = (next: CategoryDialog, category: CourseCategory) => {
        setSelected(category);
        setDialog(next);
    };

    const dialogProps = (name: CategoryDialog) => ({
        open: dialog === name,
        onOpenChange: (isOpen: boolean) => setDialog(isOpen ? name : null),
    });

    return (
        <div className="grid max-w-3xl gap-4">
            <AddCategoryForm />

            <CategoriesTable
                categories={categories}
                onRename={(category) => open('rename', category)}
                onDelete={(category) => open('delete', category)}
            />

            <RenameCategoryDialog
                category={selected}
                {...dialogProps('rename')}
            />
            <DeleteCategoryDialog
                category={selected}
                {...dialogProps('delete')}
            />
        </div>
    );
}
