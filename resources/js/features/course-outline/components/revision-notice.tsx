import { History } from 'lucide-react';
import { TextLink } from '@/components/common/text-link';
import { Alert, AlertDescription } from '@/components/ui/alert';
import type { LessonRevisionSummary } from '@/features/course-outline/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/organization/courses/lessons';

export type RevisionNoticeProps = {
    /** The course's public id. */
    courseId: string;
    /** The lesson's public id. */
    lessonId: string;
    revision: LessonRevisionSummary;
};

/**
 * Says at the top of a revision page that this is a saved state of the
 * lesson and not necessarily the lesson as it is now (CRS-15; openspec:
 * lesson-revisions): which revision, saved when and by whom, whether the
 * lesson has changed since, and the way back to the lesson. It is part of
 * the page, not an alert, so it is a note.
 */
export function RevisionNotice({
    courseId,
    lessonId,
    revision,
}: RevisionNoticeProps) {
    const { t, locale } = useTranslation();
    const { dateTime } = useDateFormat();
    const organization = useOrganizationSlug();
    const number = new Intl.NumberFormat(locale).format(revision.number);
    const date = dateTime(revision.savedAt);

    return (
        <Alert
            role="note"
            className="border-info/40 bg-info-soft text-info"
            data-test="revision-notice"
            data-current={revision.current ? 'true' : 'false'}
        >
            <History aria-hidden="true" />
            <AlertDescription className="text-info">
                <p>
                    {revision.savedBy === null
                        ? t(
                              'You are reading revision :number, saved on :date.',
                              {
                                  number,
                                  date,
                              },
                          )
                        : t(
                              'You are reading revision :number, saved on :date by :name.',
                              { number, date, name: revision.savedBy },
                          )}
                </p>
                <p>
                    {revision.current
                        ? t('This is the lesson as it is now.')
                        : t('The lesson has changed since.')}
                </p>
                <TextLink
                    href={show([organization, courseId, lessonId])}
                    className="inline-flex min-h-6 items-center font-medium text-info"
                    data-test="revision-lesson-link"
                >
                    {t('Go to the lesson as it is now')}
                </TextLink>
            </AlertDescription>
        </Alert>
    );
}
