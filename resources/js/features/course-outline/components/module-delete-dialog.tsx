import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import type { OutlineModule } from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/organization/courses/modules';

export type ModuleDeleteDialogProps = {
    /** The course's public id. */
    courseId: string;
    module: OutlineModule | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Confirms deleting a module (CRS-04). Its lessons go with it, so the
 * question says how many it holds.
 */
export function ModuleDeleteDialog({
    courseId,
    module,
    open,
    onOpenChange,
}: ModuleDeleteDialogProps) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const [processing, setProcessing] = useState(false);

    const title = module?.title ?? '';
    const lessons = module?.lessons.length ?? 0;

    const question = () => {
        if (lessons === 0) {
            return t(
                'Delete the module :title? It has no lessons. This cannot be undone.',
                { title },
            );
        }

        return lessons === 1
            ? t(
                  'Delete the module :title and its lesson? This cannot be undone.',
                  { title },
              )
            : t(
                  'Delete the module :title and its :count lessons? This cannot be undone.',
                  {
                      title,
                      count: new Intl.NumberFormat(locale).format(lessons),
                  },
              );
    };

    const deleteModule = () => {
        if (!module) {
            return;
        }

        router.delete(destroy.url([organization, courseId, module.id]), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                onOpenChange(false);
            },
        });
    };

    return (
        <ConfirmDialog
            open={open}
            onOpenChange={onOpenChange}
            title={t('Delete module')}
            description={question()}
            cancelLabel={t('Keep module')}
            confirmLabel={t('Delete module')}
            confirmTestId="delete-module-confirm"
            processing={processing}
            onConfirm={deleteModule}
        />
    );
}
