import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import type { OutlineLesson } from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/organization/courses/lessons';

export type OutlineLessonDeleteDialogProps = {
    /** The course's public id. */
    courseId: string;
    lesson: Pick<OutlineLesson, 'id' | 'title'> | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Confirms deleting a lesson from the builder (CRS-05). The server comes
 * back to the builder with a toast and the fresh outline.
 */
export function OutlineLessonDeleteDialog({
    courseId,
    lesson,
    open,
    onOpenChange,
}: OutlineLessonDeleteDialogProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [processing, setProcessing] = useState(false);

    const deleteLesson = () => {
        if (!lesson) {
            return;
        }

        router.delete(destroy.url([organization, courseId, lesson.id]), {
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
            title={t('Delete lesson')}
            description={t('Delete the lesson :title? This cannot be undone.', {
                title: lesson?.title ?? '',
            })}
            cancelLabel={t('Keep lesson')}
            confirmLabel={t('Delete lesson')}
            confirmTestId="delete-lesson-confirm"
            processing={processing}
            onConfirm={deleteLesson}
        />
    );
}
