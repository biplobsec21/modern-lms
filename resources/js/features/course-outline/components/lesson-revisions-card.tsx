import { TextLink } from '@/components/common/text-link';
import { SectionCard } from '@/components/data/section-card';
import { Badge } from '@/components/ui/badge';
import type { LessonRevisionSummary } from '@/features/course-outline/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/organization/courses/lessons/revisions';

export type LessonRevisionsCardProps = {
    /** The course's public id. */
    courseId: string;
    /** The lesson's public id. */
    lessonId: string;
    /** Newest first. */
    revisions: LessonRevisionSummary[];
};

/**
 * The saved states of a lesson (CRS-15; openspec: lesson-revisions), newest
 * first: number, who saved it and when, which revision it was restored from,
 * and which one the lesson holds now. Each links to the revision, read-only.
 * The server sends them only to people who write the course, so the page
 * renders this card only then.
 */
export function LessonRevisionsCard({
    courseId,
    lessonId,
    revisions,
}: LessonRevisionsCardProps) {
    const { t, locale } = useTranslation();
    const { dateTime } = useDateFormat();
    const organization = useOrganizationSlug();
    const number = new Intl.NumberFormat(locale);

    return (
        <SectionCard
            title={t('Revisions')}
            description={t(
                'Every saved state of this lesson. Only people who write this course see this.',
            )}
        >
            <div data-test="lesson-revisions">
                {revisions.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('No revisions yet.')}
                    </p>
                ) : (
                    <ul className="grid gap-3 text-sm">
                        {revisions.map((revision) => (
                            <li
                                key={revision.id}
                                data-test="lesson-revision-row"
                                data-current={
                                    revision.current ? 'true' : 'false'
                                }
                                className="grid gap-0.5 border-t pt-3 first:border-t-0 first:pt-0"
                            >
                                <div className="flex flex-wrap items-center gap-2">
                                    <TextLink
                                        href={show([
                                            organization,
                                            courseId,
                                            lessonId,
                                            revision.id,
                                        ])}
                                        data-test="lesson-revision-link"
                                        className="inline-flex min-h-6 items-center font-medium"
                                    >
                                        {t('Revision :number', {
                                            number: number.format(
                                                revision.number,
                                            ),
                                        })}
                                    </TextLink>
                                    {revision.current ? (
                                        <Badge variant="secondary">
                                            {t('Current')}
                                        </Badge>
                                    ) : null}
                                </div>
                                {revision.savedBy === null ? (
                                    <>
                                        <p className="text-xs text-muted-foreground">
                                            {dateTime(revision.savedAt)}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {t('Before revisions were kept')}
                                        </p>
                                    </>
                                ) : (
                                    <p className="text-xs text-muted-foreground">
                                        {t(':date by :name', {
                                            date: dateTime(revision.savedAt),
                                            name: revision.savedBy,
                                        })}
                                    </p>
                                )}
                                {revision.restoredFrom !== null ? (
                                    <p className="text-xs text-muted-foreground">
                                        {t('Restored from revision :number', {
                                            number: number.format(
                                                revision.restoredFrom,
                                            ),
                                        })}
                                    </p>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </SectionCard>
    );
}
