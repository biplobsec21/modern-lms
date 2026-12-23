import { router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { Button } from '@/components/ui/button';
import type { LessonDetails } from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/organization/courses/lessons';

export type LessonDeleteButtonProps = {
    /** The course's public id. */
    courseId: string;
    lesson: Pick<LessonDetails, 'id' | 'title'>;
};

/**
 * "Delete lesson" with its confirmation (CRS-05). Show it only to someone
 * who may edit the course. The server checks again, then goes back to the
 * course's outline.
 */
export function LessonDeleteButton({
    courseId,
    lesson,
}: LessonDeleteButtonProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const deleteLesson = () => {
        router.visit(destroy([organization, courseId, lesson.id]), {
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setOpen(false);
            },
        });
    };

    return (
        <>
            <Button
                type="button"
                variant="outline"
                data-test="delete-lesson"
                onClick={() => setOpen(true)}
            >
                <Trash2 aria-hidden="true" />
                {t('Delete lesson')}
            </Button>

            <ConfirmDialog
                open={open}
                onOpenChange={setOpen}
                title={t('Delete lesson')}
                description={t(
                    'Delete the lesson :title? This cannot be undone.',
                    { title: lesson.title },
                )}
                cancelLabel={t('Keep lesson')}
                confirmLabel={t('Delete lesson')}
                confirmTestId="delete-lesson-confirm"
                processing={processing}
                onConfirm={deleteLesson}
            />
        </>
    );
}
