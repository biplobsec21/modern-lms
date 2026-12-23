import { Eye } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import type { CourseReview } from '@/features/course-lifecycle/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';

export type LifecycleReviewNoteProps = {
    review: CourseReview;
    /** Whether this viewer may withdraw the review (the server decides). */
    canWithdraw: boolean;
};

/**
 * An open review on the course page: who asked for it, when and with what
 * note, and that the course cannot be edited until the review is decided
 * or withdrawn. It is part of the page, not an alert, so it is a note.
 */
export function LifecycleReviewNote({
    review,
    canWithdraw,
}: LifecycleReviewNoteProps) {
    const { t } = useTranslation();
    const { dateTime } = useDateFormat();
    const date = dateTime(review.at);

    return (
        <Alert
            role="note"
            className="border-info/40 bg-info-soft text-info"
            data-test="lifecycle-review"
        >
            <Eye aria-hidden="true" />
            <AlertDescription className="text-info">
                <p>
                    {review.by === null
                        ? t('Review requested on :date.', { date })
                        : t('Review requested by :name on :date.', {
                              name: review.by,
                              date,
                          })}
                </p>
                {review.note ? (
                    <blockquote
                        className="border-s-2 border-info/40 ps-2.5 break-words whitespace-pre-line text-foreground"
                        data-test="lifecycle-review-note"
                    >
                        {review.note}
                    </blockquote>
                ) : null}
                <p>
                    {canWithdraw
                        ? t(
                              'This course is in review and cannot be changed. Withdraw the review to keep editing.',
                          )
                        : t('This course is in review and cannot be changed.')}
                </p>
            </AlertDescription>
        </Alert>
    );
}
