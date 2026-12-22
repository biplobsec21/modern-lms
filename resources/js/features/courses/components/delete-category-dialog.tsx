import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import type { CourseCategory } from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/organization/course-categories';

export type DeleteCategoryDialogProps = {
    category: Pick<CourseCategory, 'id' | 'name'> | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms deleting a category. Its courses stay, without a category. */
export function DeleteCategoryDialog({
    category,
    open,
    onOpenChange,
}: DeleteCategoryDialogProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [processing, setProcessing] = useState(false);

    const deleteCategory = () => {
        if (!category) {
            return;
        }

        router.visit(destroy([organization, category.id]), {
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
            title={t('Delete category')}
            description={t(
                'Delete the category :name? Its courses stay, without a category.',
                { name: category?.name ?? '' },
            )}
            cancelLabel={t('Keep category')}
            confirmLabel={t('Delete category')}
            confirmTestId="delete-category-confirm"
            processing={processing}
            onConfirm={deleteCategory}
        />
    );
}
