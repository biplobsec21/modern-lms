import { router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { Button } from '@/components/ui/button';
import type { CourseDetails } from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/organization/courses';

export type DeleteCourseButtonProps = {
    course: Pick<CourseDetails, 'id' | 'title'>;
};

/**
 * "Delete course" with its confirmation. Show it only when the server says
 * the course may be deleted. The server checks again: it goes back to the
 * list, or stays and says in a toast why a course still in use (in a
 * program, or required by another course) cannot be deleted.
 */
export function DeleteCourseButton({ course }: DeleteCourseButtonProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const deleteCourse = () => {
        router.visit(destroy([organization, course.id]), {
            preserveScroll: true,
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
                data-test="delete-course"
                onClick={() => setOpen(true)}
            >
                <Trash2 aria-hidden="true" />
                {t('Delete course')}
            </Button>

            <ConfirmDialog
                open={open}
                onOpenChange={setOpen}
                title={t('Delete course')}
                description={t(
                    'Delete the course :title? This cannot be undone.',
                    { title: course.title },
                )}
                cancelLabel={t('Keep course')}
                confirmLabel={t('Delete course')}
                confirmTestId="delete-course-confirm"
                processing={processing}
                onConfirm={deleteCourse}
            />
        </>
    );
}
