import { DetailItem } from '@/components/data/detail-item';
import { SectionCard } from '@/components/data/section-card';
import type { CourseVersionDetails } from '@/features/course-lifecycle/types';
import { useTranslation } from '@/hooks/use-translation';
import { formatDuration } from '@/lib/duration';

export type VersionDetailsCardProps = {
    details: CourseVersionDetails;
    /** What the publisher wrote about this version. */
    note: string | null;
};

/**
 * The facts of a course as a version holds them (CRS-09): category, level,
 * language and duration at publication, and the publisher's note.
 */
export function VersionDetailsCard({ details, note }: VersionDetailsCardProps) {
    const { t, locale } = useTranslation();
    const missing = (text: string) => (
        <span className="text-muted-foreground">{text}</span>
    );

    return (
        <SectionCard title={t('Details')}>
            <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-4">
                <DetailItem label={t('Category')}>
                    {details.category ?? missing(t('No category'))}
                </DetailItem>
                <DetailItem label={t('Level')}>
                    {details.level ?? missing(t('Not provided'))}
                </DetailItem>
                <DetailItem label={t('Language')}>
                    {details.language}
                </DetailItem>
                <DetailItem label={t('Estimated duration')}>
                    {details.durationMinutes === null
                        ? missing(t('Not provided'))
                        : formatDuration(details.durationMinutes, t, locale)}
                </DetailItem>
                {note ? (
                    <div
                        className="sm:col-span-2 lg:col-span-4"
                        data-test="version-note"
                    >
                        <DetailItem label={t('What changed')}>
                            <span className="whitespace-pre-line">{note}</span>
                        </DetailItem>
                    </div>
                ) : null}
            </dl>
        </SectionCard>
    );
}
