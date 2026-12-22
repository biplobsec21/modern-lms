import { DetailItem } from '@/components/data/detail-item';
import { SectionCard } from '@/components/data/section-card';
import { Badge } from '@/components/ui/badge';
import { formatDuration } from '@/features/courses/lib/duration';
import type { CourseDetails } from '@/features/courses/types';
import { useTranslation } from '@/hooks/use-translation';

export type CourseDetailsCardProps = {
    course: CourseDetails;
};

/** A course's facts: category, level, language, duration, people and tags. */
export function CourseDetailsCard({ course }: CourseDetailsCardProps) {
    const { t, locale } = useTranslation();
    const missing = (text: string) => (
        <span className="text-muted-foreground">{text}</span>
    );

    return (
        <SectionCard title={t('Details')}>
            <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
                <DetailItem label={t('Category')}>
                    {course.category?.name ?? missing(t('No category'))}
                </DetailItem>
                <DetailItem label={t('Level')}>
                    {course.level ?? missing(t('Not provided'))}
                </DetailItem>
                <DetailItem label={t('Language')}>
                    <span lang={course.language.code}>
                        {course.language.label}
                    </span>
                </DetailItem>
                <DetailItem label={t('Estimated duration')}>
                    {course.durationMinutes === null
                        ? missing(t('Not provided'))
                        : formatDuration(course.durationMinutes, t, locale)}
                </DetailItem>
                <DetailItem label={t('Owner')}>
                    {course.owner?.name ?? missing(t('No current owner'))}
                </DetailItem>
                <DetailItem label={t('Instructors')}>
                    {course.instructors.length > 0
                        ? course.instructors
                              .map((person) => person.name)
                              .join(', ')
                        : missing(t('None'))}
                </DetailItem>
                <DetailItem label={t('Tags')}>
                    {course.tags.length > 0 ? (
                        <span className="inline-flex flex-wrap gap-1">
                            {course.tags.map((tag) => (
                                <Badge key={tag} variant="secondary">
                                    {tag}
                                </Badge>
                            ))}
                        </span>
                    ) : (
                        missing(t('None'))
                    )}
                </DetailItem>
            </dl>
        </SectionCard>
    );
}
